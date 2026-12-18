const CHUNK_ERROR_PATTERN = /Failed to fetch dynamically imported module|Importing a module script failed|Loading chunk .* failed|ChunkLoadError/i

export function recoverLazyImport(importer, routeKey, browser = globalThis.window) {
  const storageKey = `al_lazy_reload_${routeKey}`

  return importer()
    .then((module) => {
      browser?.sessionStorage?.removeItem(storageKey)
      return module
    })
    .catch((error) => {
      const isChunkError = CHUNK_ERROR_PATTERN.test(error?.message || '')
      const alreadyReloaded = browser?.sessionStorage?.getItem(storageKey) === '1'

      if (!isChunkError || !browser || alreadyReloaded) {
        browser?.sessionStorage?.removeItem(storageKey)
        throw error
      }

      browser.sessionStorage?.setItem(storageKey, '1')
      browser.location.reload()

      return new Promise(() => {})
    })
}
