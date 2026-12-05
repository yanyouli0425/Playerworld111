<?php

namespace app\common\service;

use Throwable;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;

/**
 * 敏感词检测服务类
 */
class SensitiveWordService
{
    /**
     * 获取 AppCode（必填）
     */
    private function getAppCode(): string
    {
        return (string)(get_sys_config('aliyun_sensitive_word_app_code') ?: '');
    }

    /**
     * 获取接口地址（内置，不做兼容配置）
     */
    private function getApiUrl(): string
    {
        return (string)(get_sys_config('aliyun_sensitive_word_api_url') ?: '');
    }

    /**
     * 获取超时时间（内置，不做兼容配置）
     */
    private function getTimeout(): int
    {
        return 10;
    }

    /**
     * 检测敏感词（使用 APPCODE 认证）
     * @param string $text 待检测的文本，长度20000个字节（约6666个中文）内
     * @return array 检测结果
     * @throws Throwable
     */
    public function checkByAppCode(string $text): array
    {
        if ($this->getAppCode() === '') {
            throw new \Exception('敏感词检测配置缺失(AppCode)');
        }

        $apiUrl = trim($this->getApiUrl());
        if ($apiUrl === '') {
            throw new \Exception('敏感词检测配置缺失(ApiUrl)');
        }

        // 验证文本长度（20000字节）
        if (strlen($text) > 20000) {
            throw new \Exception('文本长度不能超过20000个字节');
        }

        if (empty(trim($text))) {
            throw new \Exception('文本内容不能为空');
        }

        $client = new Client([
            'timeout' => $this->getTimeout(),
        ]);

        try {
            $response = $client->post($apiUrl, [
                'headers' => [
                    'Authorization' => 'APPCODE ' . $this->getAppCode(),
                    'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
                ],
                'form_params' => [
                    'text' => $text,
                ],
            ]);

            $result = json_decode($response->getBody()->getContents(), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('接口返回数据格式错误');
            }

            return $result;
        } catch (GuzzleException $e) {
            // 获取详细错误信息
            $errorMsg = $e->getMessage();
            if ($e instanceof RequestException && $e->hasResponse()) {
                $response = $e->getResponse();
                $statusCode = $response->getStatusCode();
                $body = $response->getBody()->getContents();
                $errorMsg .= " (状态码: {$statusCode}, 响应: {$body})";
            }
            
            if (env('APP_DEBUG', false)) {
                throw new \Exception('敏感词检测失败：' . $errorMsg);
            } else {
                throw new \Exception('敏感词检测失败，请稍后重试');
            }
        }
    }

    /**
     * 检测敏感词（默认使用 APPCODE，更简单）
     * @param string $text 待检测的文本，长度20000个字节（约6666个中文）内
     * @return array 检测结果
     * @throws Throwable
     */
    public function check(string $text): array
    {
        return $this->checkByAppCode($text);
    }

    /**
     * 检测并过滤敏感词（替换为*）
     * @param string $text 待检测的文本
     * @return array ['text' => '过滤后的文本', 'has_sensitive' => bool, 'sensitive_words' => array]
     * @throws Throwable
     */
    public function filter(string $text): array
    {
        $isFilter = get_sys_config('is_filter');
        if ($isFilter !== '1') {
            // 不进行过滤，返回原文本
            return [
                'text' => $text,
                'has_sensitive' => false,
                'sensitive_words' => [],
            ];
        }

        $result = $this->check($text);
        
        // 检查接口返回状态
        $code = $result['code'] ?? 200;
        if ($code != 200) {
            // 接口返回错误，返回原文本（不进行过滤）
            return [
                'text' => $text,
                'has_sensitive' => false,
                'sensitive_words' => [],
            ];
        }
        
        // 检查是否合规
        $data = $result['data'] ?? [];
        $resultCode = $data['result'] ?? '1';
        
        // result: 1=合规, 2=不合规, 3=疑似, 4=审核失败
        if ($resultCode == '1') {
            // 合规，直接返回原文本
            return [
                'text' => $text,
                'has_sensitive' => false,
                'sensitive_words' => [],
            ];
        }
        
        // 不合规或疑似，提取敏感词并替换
        $sensitiveWords = $this->extractSensitiveWords($data);
        $filteredText = $this->replaceSensitiveWords($text, $sensitiveWords);
        
        return [
            'text' => $filteredText,
            'has_sensitive' => true,
            'sensitive_words' => $sensitiveWords,
        ];
    }

    /**
     * 从检测结果中提取敏感词列表
     * @param array $data 检测结果数据
     * @return array 敏感词列表（去重）
     */
    private function extractSensitiveWords(array $data): array
    {
        $sensitiveWords = [];
        $resultItems = $data['resultItems'] ?? [];
        
        foreach ($resultItems as $item) {
            $hits = $item['hits'] ?? [];
            foreach ($hits as $hit) {
                // 从 wordHitPositions 中提取关键词
                $wordHitPositions = $hit['wordHitPositions'] ?? [];
                foreach ($wordHitPositions as $wordHit) {
                    $keyword = $wordHit['keyword'] ?? '';
                    if (!empty($keyword)) {
                        $sensitiveWords[] = $keyword;
                    }
                }
                
                // 从 words 中提取关键词（备用）
                $words = $hit['words'] ?? [];
                foreach ($words as $word) {
                    if (!empty($word) && !in_array($word, $sensitiveWords)) {
                        $sensitiveWords[] = $word;
                    }
                }
            }
        }
        
        // 去重并按长度倒序排列（先替换长词，避免短词被长词包含）
        $sensitiveWords = array_unique($sensitiveWords);
        usort($sensitiveWords, function($a, $b) {
            return mb_strlen($b, 'UTF-8') - mb_strlen($a, 'UTF-8');
        });
        
        return array_values($sensitiveWords);
    }

    /**
     * 替换文本中的敏感词为*
     * @param string $text           原文本
     * @param array  $sensitiveWords 敏感词列表
     * @return string 替换后的文本
     */
    private function replaceSensitiveWords(string $text, array $sensitiveWords): string
    {
        if (empty($sensitiveWords)) {
            return $text;
        }
        
        $result = $text;
        foreach ($sensitiveWords as $word) {
            if (empty($word)) {
                continue;
            }
            
            // 计算需要替换的*数量（按字符数，不是字节数）
            $wordLength = mb_strlen($word, 'UTF-8');
            $replacement = str_repeat('*', $wordLength);
            
            // 使用正则表达式替换敏感词（转义特殊字符，支持中文）
            $pattern = '/' . preg_quote($word, '/') . '/u';
            $result = preg_replace($pattern, $replacement, $result);
        }
        
        return $result;
    }
}
