#!/usr/bin/env node

import { readFile, writeFile } from 'node:fs/promises'
import { resolve } from 'node:path'

const GOOGLEBOT_UA = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'
const BROWSER_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/131 Safari/537.36'
const MAX_REDIRECTS = 8

function usage() {
  console.log(`Usage:
  node scripts/seo-regression.mjs capture --base-url <origin> --urls <file> --output <baseline.json>
  node scripts/seo-regression.mjs verify  --base-url <origin> --baseline <baseline.json>

Options:
  --include-sitemap <true|false>  Merge URLs from /sitemap.xml during capture (default: true)
  --concurrency <number>         Parallel URL checks (default: 6)
  --allow-target-noindex <true|false>
                                 Allow staging to add noindex while comparing all other signals (default: false)

Optional environment variables for protected staging:
  SEO_BASIC_AUTH_USER
  SEO_BASIC_AUTH_PASSWORD

The URL file may be a plain-text list or a Search Console CSV export. No requests
other than GET are made. Baselines may contain private Search Console URLs; keep
them outside Git unless the owner explicitly approves committing them.`)
}

function parseArgs(argv) {
  const [command, ...rest] = argv
  const options = {}

  for (let index = 0; index < rest.length; index += 2) {
    const key = rest[index]
    const value = rest[index + 1]
    if (!key?.startsWith('--') || value === undefined) {
      throw new Error(`Invalid argument near ${key ?? '(end)'}`)
    }
    options[key.slice(2)] = value
  }

  if (!['capture', 'verify'].includes(command)) {
    throw new Error('Command must be capture or verify.')
  }

  if (!options['base-url']) {
    throw new Error('--base-url is required.')
  }

  return { command, options }
}

function normalizeOrigin(value) {
  const url = new URL(value)
  return `${url.protocol}//${url.host}`
}

function decodeHtml(value = '') {
  return value
    .replaceAll('&amp;', '&')
    .replaceAll('&quot;', '"')
    .replaceAll('&#39;', "'")
    .replaceAll('&lt;', '<')
    .replaceAll('&gt;', '>')
    .trim()
}

function tagAttribute(tag, name) {
  const match = tag.match(new RegExp(`\\b${name}\\s*=\\s*["']([^"']*)["']`, 'i'))
  return match ? decodeHtml(match[1]) : null
}

function firstTag(html, expression) {
  return html.match(expression)?.[0] ?? null
}

function extractMetadata(html) {
  const title = decodeHtml(html.match(/<title[^>]*>([\s\S]*?)<\/title>/i)?.[1] ?? '') || null
  const canonicalTag = firstTag(html, /<link\b[^>]*\brel=["'][^"']*canonical[^"']*["'][^>]*>/i)
  const robotsTag = firstTag(html, /<meta\b[^>]*\bname=["']robots["'][^>]*>/i)
  const htmlTag = firstTag(html, /<html\b[^>]*>/i)
  const alternates = [...html.matchAll(/<link\b[^>]*\brel=["'][^"']*alternate[^"']*["'][^>]*>/gi)]
    .map(([tag]) => ({ hreflang: tagAttribute(tag, 'hreflang'), href: tagAttribute(tag, 'href') }))
    .filter((item) => item.hreflang && item.href)
    .sort((left, right) => left.hreflang.localeCompare(right.hreflang) || left.href.localeCompare(right.href))

  const structuredDataTypes = []
  for (const match of html.matchAll(/<script\b[^>]*type=["']application\/ld\+json["'][^>]*>([\s\S]*?)<\/script>/gi)) {
    try {
      const value = JSON.parse(match[1])
      collectStructuredDataTypes(value, structuredDataTypes)
    } catch {
      structuredDataTypes.push('INVALID_JSON_LD')
    }
  }

  return {
    title,
    canonical: canonicalTag ? tagAttribute(canonicalTag, 'href') : null,
    robots: robotsTag ? tagAttribute(robotsTag, 'content') : null,
    htmlLang: htmlTag ? tagAttribute(htmlTag, 'lang') : null,
    htmlDir: htmlTag ? tagAttribute(htmlTag, 'dir') : null,
    hreflang: alternates,
    structuredDataTypes: [...new Set(structuredDataTypes)].sort(),
  }
}

function collectStructuredDataTypes(value, output) {
  if (Array.isArray(value)) {
    value.forEach((item) => collectStructuredDataTypes(item, output))
    return
  }

  if (!value || typeof value !== 'object') return

  const type = value['@type']
  if (Array.isArray(type)) output.push(...type.map(String))
  else if (type) output.push(String(type))

  if (Array.isArray(value['@graph'])) {
    value['@graph'].forEach((item) => collectStructuredDataTypes(item, output))
  }
}

function authHeaders(url) {
  if (new URL(url).origin !== 'https://staging.artisanleatherom.com') return {}
  const username = process.env.SEO_BASIC_AUTH_USER
  const password = process.env.SEO_BASIC_AUTH_PASSWORD
  if (!username && !password) return {}
  if (!username || !password) throw new Error('Both SEO_BASIC_AUTH_USER and SEO_BASIC_AUTH_PASSWORD are required.')
  return { Authorization: `Basic ${Buffer.from(`${username}:${password}`).toString('base64')}` }
}

async function fetchWithRedirects(input, userAgent) {
  let current = input
  const redirects = []

  for (let count = 0; count <= MAX_REDIRECTS; count += 1) {
    const response = await fetch(current, {
      method: 'GET',
      redirect: 'manual',
      headers: { 'User-Agent': userAgent, Accept: 'text/html,application/xhtml+xml', ...authHeaders(current) },
    })

    if (response.status >= 300 && response.status < 400) {
      const location = response.headers.get('location')
      if (!location) break
      const target = new URL(location, current).toString()
      redirects.push({ status: response.status, from: current, to: target })
      current = target
      continue
    }

    const html = await response.text()
    return {
      status: response.status,
      finalUrl: current,
      redirects,
      contentType: response.headers.get('content-type'),
      ...extractMetadata(html),
    }
  }

  throw new Error(`Too many redirects for ${input}`)
}

function extractUrls(text, origin) {
  const matches = text.match(/https?:\/\/[^\s,"'<>]+/g) ?? []
  const urls = []

  for (const value of matches) {
    try {
      const url = new URL(value.replace(/[),.;]+$/, ''))
      if (url.origin === origin) urls.push(url.toString())
    } catch {
      // Ignore non-URL cells and malformed lines from exports.
    }
  }

  return urls
}

async function sitemapSnapshot(origin) {
  const response = await fetch(`${origin}/sitemap.xml`, {
    redirect: 'error',
    headers: { 'User-Agent': GOOGLEBOT_UA, Accept: 'application/xml,text/xml,*/*', ...authHeaders(origin) },
  })
  const body = await response.text()
  if (!response.ok) throw new Error(`Sitemap returned HTTP ${response.status}.`)
  const urls = [...body.matchAll(/<loc>([\s\S]*?)<\/loc>/gi)].map((match) => decodeHtml(match[1]))
  return { status: response.status, urls: [...new Set(urls)].sort() }
}

function sitemapContains(sitemapUrls, requestedUrl) {
  const requested = new URL(requestedUrl)
  return sitemapUrls.some((value) => {
    try {
      const candidate = new URL(value)
      return candidate.pathname === requested.pathname && candidate.search === requested.search
    } catch {
      return false
    }
  })
}

async function mapLimit(items, limit, callback) {
  const results = new Array(items.length)
  let cursor = 0

  async function worker() {
    while (cursor < items.length) {
      const index = cursor++
      results[index] = await callback(items[index], index)
    }
  }

  await Promise.all(Array.from({ length: Math.min(limit, items.length) }, worker))
  return results
}

function targetUrl(sourceUrl, sourceOrigin, targetOrigin) {
  const url = new URL(sourceUrl)
  if (url.origin !== sourceOrigin) throw new Error(`Baseline URL is outside ${sourceOrigin}: ${sourceUrl}`)
  return `${targetOrigin}${url.pathname}${url.search}`
}

async function capture(baseUrl, urlFile, includeSitemap, concurrency) {
  const origin = normalizeOrigin(baseUrl)
  const sitemap = await sitemapSnapshot(origin)
  const sourceText = await readFile(resolve(urlFile), 'utf8')
  const suppliedUrls = extractUrls(sourceText, origin)
  const urls = [...new Set([...suppliedUrls, ...(includeSitemap ? sitemap.urls : [])])].sort()

  const pages = await mapLimit(urls, concurrency, async (url) => {
    process.stderr.write(`Capture ${url}\n`)
    try {
      const [browser, googlebot] = await Promise.all([
        fetchWithRedirects(url, BROWSER_UA),
        fetchWithRedirects(url, GOOGLEBOT_UA),
      ])
      return { url, sitemapIncluded: sitemapContains(sitemap.urls, url), browser, googlebot }
    } catch (error) {
      return { url, sitemapIncluded: sitemapContains(sitemap.urls, url), error: error.message }
    }
  })

  return {
    schemaVersion: 1,
    capturedAt: new Date().toISOString(),
    sourceOrigin: origin,
    urlCount: pages.length,
    sitemapStatus: sitemap.status,
    pages,
  }
}

function stablePageView(page) {
  const responseView = (response) => response ? {
    status: response.status,
    finalPath: new URL(response.finalUrl).pathname + new URL(response.finalUrl).search,
    redirects: response.redirects.map(({ status, from, to }) => ({
      status,
      fromPath: new URL(from).pathname + new URL(from).search,
      toPath: new URL(to).pathname + new URL(to).search,
    })),
    title: response.title,
    canonical: response.canonical,
    robots: response.robots,
    htmlLang: response.htmlLang,
    htmlDir: response.htmlDir,
    hreflang: response.hreflang,
    structuredDataTypes: response.structuredDataTypes,
  } : null

  return {
    sitemapIncluded: page.sitemapIncluded,
    error: page.error ?? null,
    browser: responseView(page.browser),
    googlebot: responseView(page.googlebot),
  }
}

function comparison(expected, actual, allowTargetNoindex) {
  const expectedView = structuredClone(expected)
  const actualView = structuredClone(actual)
  const intentionalDifferences = []

  if (allowTargetNoindex) {
    for (const agent of ['browser', 'googlebot']) {
      const robots = actualView[agent]?.robots?.toLowerCase() ?? ''
      if (robots.split(',').map((value) => value.trim()).includes('noindex')) {
        intentionalDifferences.push(`${agent}.robots=${actualView[agent].robots}`)
        actualView[agent].robots = expectedView[agent]?.robots ?? null
      }
    }
  }

  return {
    passed: JSON.stringify(expectedView) === JSON.stringify(actualView),
    intentionalDifferences,
  }
}

async function verify(baseUrl, baseline, concurrency, allowTargetNoindex) {
  const targetOrigin = normalizeOrigin(baseUrl)
  const sitemap = await sitemapSnapshot(targetOrigin)
  const pages = await mapLimit(baseline.pages, concurrency, async (expected) => {
    const url = targetUrl(expected.url, baseline.sourceOrigin, targetOrigin)
    process.stderr.write(`Verify ${url}\n`)
    try {
      const [browser, googlebot] = await Promise.all([
        fetchWithRedirects(url, BROWSER_UA),
        fetchWithRedirects(url, GOOGLEBOT_UA),
      ])
      const actual = { url, sitemapIncluded: sitemapContains(sitemap.urls, url), browser, googlebot }
      const expectedView = stablePageView(expected)
      const actualView = stablePageView(actual)
      const result = comparison(expectedView, actualView, allowTargetNoindex)
      return { url, ...result, expected: expectedView, actual: actualView }
    } catch (error) {
      return { url, passed: false, expected: stablePageView(expected), actual: { error: error.message } }
    }
  })

  return {
    schemaVersion: 1,
    verifiedAt: new Date().toISOString(),
    baselineOrigin: baseline.sourceOrigin,
    targetOrigin,
    passed: pages.every((page) => page.passed),
    failures: pages.filter((page) => !page.passed),
    checked: pages.length,
  }
}

async function main() {
  if (process.argv.includes('--help') || process.argv.length < 3) {
    usage()
    return
  }

  const { command, options } = parseArgs(process.argv.slice(2))
  const concurrency = Number.parseInt(options.concurrency ?? '6', 10)
  if (!Number.isInteger(concurrency) || concurrency < 1 || concurrency > 20) {
    throw new Error('--concurrency must be an integer from 1 to 20.')
  }

  if (command === 'capture') {
    if (!options.urls || !options.output) throw new Error('capture requires --urls and --output.')
    const result = await capture(options['base-url'], options.urls, options['include-sitemap'] !== 'false', concurrency)
    await writeFile(resolve(options.output), `${JSON.stringify(result, null, 2)}\n`, { mode: 0o600 })
    console.log(`Captured ${result.urlCount} URLs to ${resolve(options.output)}`)
    return
  }

  if (!options.baseline) throw new Error('verify requires --baseline.')
  const baseline = JSON.parse(await readFile(resolve(options.baseline), 'utf8'))
  const result = await verify(
    options['base-url'],
    baseline,
    concurrency,
    options['allow-target-noindex'] === 'true',
  )
  console.log(JSON.stringify(result, null, 2))
  if (!result.passed) process.exitCode = 1
}

main().catch((error) => {
  console.error(`SEO regression check failed: ${error.message}`)
  process.exitCode = 1
})
