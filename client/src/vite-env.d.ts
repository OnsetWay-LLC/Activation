/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** أصل الباك إند. لو فاضي بينشتق من عنوان الصفحة — شوف lib/api.ts */
  readonly VITE_API_URL?: string
  /** كود المنتج اللي بيبيعه هالموقع (مثلاً restaurant أو salon) — لازم يطابق products.code. */
  readonly VITE_PRODUCT_CODE?: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}
