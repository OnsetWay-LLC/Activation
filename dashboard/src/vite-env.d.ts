/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** أصل الباك إند. لو فاضي بينشتق من عنوان الصفحة — شوف lib/api.ts */
  readonly VITE_API_URL?: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}
