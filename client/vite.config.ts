import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { fileURLToPath, URL } from 'node:url'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  /*
  | host: true بتخلّي Vite يسمع على 0.0.0.0 بدل 127.0.0.1 وحده.
  |
  | الافتراضي بيربط على localhost فقط، يعني الجهاز نفسه بيفتح الصفحة
  | والموبايل على نفس الشبكة بياخد "رفض الاتصال". لازمة للفحص من
  | جهاز تاني على الشبكة.
  */
  server: { port: 5174,

    /*
    | strictPort: لو المنفذ محجوز، افشل بصوت بدل ما تقفز.
    |
    | Vite افتراضياً بيجرّب المنفذ اللي بعده بصمت. والنتيجة نسخة
    | تانية بكود قديم على منفذ **مش موجود في FRONTEND_ORIGINS**،
    | فالمتصفح بيحجب كل نداءاتها وبتعلق الشاشة على التحميل بلا أي
    | رسالة تفسّر السبب.
    |
    | الفشل الصريح أوضح: "Port 5174 is already in use".
    */
    strictPort: true, host: true },
})
