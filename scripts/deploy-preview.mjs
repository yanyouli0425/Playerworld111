import { execFileSync } from 'node:child_process'
import { cpSync, mkdtempSync, readdirSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = fileURLToPath(new URL('../', import.meta.url))
const git = (...args) => execFileSync('git', args, { cwd: root, encoding: 'utf8' }).trim()
const remote = git('remote', 'get-url', 'origin')
const repository = remote.match(/github\.com[:/]([^/]+)\/([^/]+?)(?:\.git)?$/)
if (!repository) throw new Error('origin must point to this product repository on GitHub.')
if (git('status', '--porcelain')) throw new Error('Commit product changes before publishing the preview.')
git('fetch', 'origin', 'main')
const commit = git('rev-parse', 'HEAD')
if (commit !== git('rev-parse', 'origin/main')) throw new Error('Publish the current origin/main version after merging product changes.')

const manager = process.env.npm_execpath
if (!manager) throw new Error('Run this script with npm run deploy:preview or pnpm run deploy:preview.')
const base = `/${repository[2]}/`
for (const task of ['test', 'typecheck', 'build']) {
  execFileSync(process.execPath, [manager, 'run', task], { cwd: root, stdio: 'inherit', env: { ...process.env, VITE_BASE_PATH: base } })
}
const dist = resolve(root, 'dist')
writeFileSync(join(dist, '.nojekyll'), '')
writeFileSync(join(dist, 'version.json'), JSON.stringify({ commit, builtAt: new Date().toISOString() }))

const temporary = mkdtempSync(join(tmpdir(), 'playerworld-pages-'))
const published = join(temporary, 'site')
const run = args => execFileSync('git', args, { cwd: published, stdio: 'inherit' })
try {
  const existing = git('ls-remote', 'origin', 'refs/heads/gh-pages')
  if (existing) execFileSync('git', ['clone', '--single-branch', '--branch', 'gh-pages', remote, published], { stdio: 'inherit' })
  else execFileSync('git', ['init', '-b', 'gh-pages', published], { stdio: 'inherit' })
  if (!existing) run(['remote', 'add', 'origin', remote])
  for (const entry of readdirSync(published)) if (entry !== '.git') rmSync(join(published, entry), { recursive: true, force: true })
  cpSync(dist, published, { recursive: true })
  run(['add', '--all'])
  run(['-c', `user.name=${git('log', '-1', '--format=%an')}`, '-c', `user.email=${git('log', '-1', '--format=%ae')}`, 'commit', '-m', `Publish product ${commit.slice(0, 7)}`])
  run(['push', 'origin', 'HEAD:gh-pages'])
  console.log(`Published https://${repository[1]}.github.io${base} from ${commit}`)
} finally {
  rmSync(temporary, { recursive: true, force: true })
}
