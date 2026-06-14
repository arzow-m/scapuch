import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App, { normalizeHomeData } from './App.jsx'

const payload = window.__OJS_HOME_DATA__ || {}
const data = normalizeHomeData(payload)

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <App data={data} />
  </StrictMode>,
)
