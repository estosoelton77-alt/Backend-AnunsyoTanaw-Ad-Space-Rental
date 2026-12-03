// Import a required module.
import { StrictMode } from 'react'
// Import a required module.
import { createRoot } from 'react-dom/client'
// Import a required module.
import App from './App.jsx'
// Import a required module.
import './App.css'

// Mount the React application.
createRoot(document.getElementById('root')).render(
  <StrictMode>
    <App />
  </StrictMode>
)


