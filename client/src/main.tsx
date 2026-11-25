import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import App from './App'
import { ThemeProvider } from './components/ThemeProvider'
import './index.css'

/*
| i18n قبل App عن قصد: الاستيراد نفسه بيشغّل init وبيحط lang و dir
| على <html>. لو انعكس الترتيب، أول رسم بيصير بلغة فاضية ثم بيقفز
| للغة الصحيحة — وفي العربي بيقفز الاتجاه كله.
*/
import './i18n'

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <ThemeProvider>
      <BrowserRouter>
        <App />
      </BrowserRouter>
    </ThemeProvider>
  </StrictMode>,
)
