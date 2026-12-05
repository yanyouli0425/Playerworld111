-- 帖子视频字段
-- 新增媒体类型(图文/视频)及视频地址、视频封面

ALTER TABLE `ba_site_post`
  ADD COLUMN `media_type` varchar(30) NOT NULL DEFAULT 'image' COMMENT '媒体类型:image=图文,video=视频' AFTER `images`,
  ADD COLUMN `video` varchar(255) NOT NULL DEFAULT '' COMMENT '视频地址(文件URL)' AFTER `media_type`,
  ADD COLUMN `video_cover` varchar(255) NOT NULL DEFAULT '' COMMENT '视频封面(文件URL)' AFTER `video`,
  ADD KEY `media_type` (`media_type`);
