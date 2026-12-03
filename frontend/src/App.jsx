// Import a required module.
import { useEffect, useMemo, useState } from 'react'
// Import a required module.
import { api } from './api.js'

// Define an application value.
const pageSize = 20
// Define an application value.
const isStaging = window.location.hostname.includes('-dev.')
// Define an application value.
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })
// Define an application value.
const compactMoney = new Intl.NumberFormat('en-PH', {
  style: 'currency',
  currency: 'PHP',
  notation: 'compact',
  maximumFractionDigits: 1,
})
// Define an application value.
const emptySpace = { location: '', size: '', monthly_rate: '', status: 'available' }
// Define an application value.
const emptyBooking = { ad_space_id: '', start_date: '', end_date: '', status: 'requested' }
// Define an application value.
const emptyPayment = { booking_id: '', amount: '', paid_at: '', payment_method: 'cash' }

// Define a reusable function.
function messageOf(error) {
  // Return the function result.
  return error instanceof Error ? error.message : 'Something went wrong. Please try again.'
}

// Define a reusable function.
function currency(value) {
  // Return the function result.
  return money.format(Number(value) || 0)
}

// Define a reusable function.
function compactCurrency(value) {
  // Return the function result.
  return compactMoney.format(Number(value) || 0)
}

// Define a reusable function.
function formatDateTime(value) {
  // Return the function result.
  return value ? value.replace(' ', 'T').slice(0, 16) : ''
}

// Define a reusable function.
function Status({ value }) {
  {/* Return the value produced by this function. */}
  // Return the function result.
  return <span className={`status status-${value}`}>{value.replace('_', ' ')}</span>
}

// Export the main component.
export default function App() {
  // Define an application value.
  const [user, setUser] = useState(null)
  // Define an application value.
  const [checkingSession, setCheckingSession] = useState(true)
  // Define an application value.
  const [email, setEmail] = useState('')
  // Define an application value.
  const [password, setPassword] = useState('')
  // Define an application value.
  const [activeTab, setActiveTab] = useState('spaces')
  // Define an application value.
  const [spaces, setSpaces] = useState([])
  // Define an application value.
  const [bookings, setBookings] = useState([])
  // Define an application value.
  const [payments, setPayments] = useState([])
  // Define an application value.
  const [search, setSearch] = useState('')
  // Define an application value.
  const [page, setPage] = useState(0)
  // Define an application value.
  const [editor, setEditor] = useState(null)
  // Define an application value.
  const [error, setError] = useState('')
  // Define an application value.
  const [notice, setNotice] = useState('')
  // Define an application value.
  const [loading, setLoading] = useState(false)

  // Define an application value.
  const isStaff = user?.role === 'sales_staff'

  // Run an effect when dependencies change.
  useEffect(() => {
    api.get('login.php')
      .then(({ user: sessionUser }) => setUser(sessionUser))
      .catch((e) => {
        // Check whether this condition is true.
        if (e.message !== 'Authentication required') setError(messageOf(e))
      })
      .finally(() => setCheckingSession(false))
  }, [])

  // Define a reusable function.
  async function loadData() {
    // Update React state.
    setLoading(true)
    // Update React state.
    setError('')
    // Try the operation and capture any failure.
    // Attempt this operation.
    try {
      // Define an application value.
      const [nextSpaces, nextBookings, nextPayments] = await Promise.all([
        api.get('ad_spaces.php'),
        api.get('bookings.php'),
        api.get('payments.php'),
      ])
      // Update React state.
      setSpaces(nextSpaces)
      // Update React state.
      setBookings(nextBookings)
      // Update React state.
      setPayments(nextPayments)
    } catch (e) {
      // Update React state.
      setError(messageOf(e))
    } finally {
      // Update React state.
      setLoading(false)
    }
  }

  // Run an effect when dependencies change.
  useEffect(() => {
    // Check whether this condition is true.
    if (user) loadData()
  }, [user])

  // Define an application value.
  const rows = useMemo(() => {
    // Define an application value.
    const query = search.trim().toLowerCase()
    // Check whether this condition is true.
    if (activeTab === 'spaces') {
      // Return the function result.
      return spaces.filter((space) => `${space.location} ${space.size} ${space.status}`.toLowerCase().includes(query))
    }
    // Check whether this condition is true.
    if (activeTab === 'bookings') {
      // Return the function result.
      return bookings.filter((booking) =>
        `${booking.ad_space_location} ${booking.advertiser_name} ${booking.status} ${booking.start_date} ${booking.end_date}`
          .toLowerCase().includes(query),
      )
    }
    // Return the function result.
    return payments.filter((payment) => {
      // Define an application value.
      const booking = bookings.find((item) => Number(item.id) === Number(payment.booking_id))
      // Return the function result.
      return `${booking?.ad_space_location || ''} ${payment.payment_method} ${payment.amount}`.toLowerCase().includes(query)
    })
  }, [activeTab, spaces, bookings, payments, search])

  // Define an application value.
  const pageCount = Math.max(1, Math.ceil(rows.length / pageSize))
  // Define an application value.
  const visibleRows = rows.slice(page * pageSize, (page + 1) * pageSize)
  // Define an application value.
  const availableSpaceCount = spaces.filter((space) => space.status === 'available').length
  // Define an application value.
  const requestedBookingCount = bookings.filter((booking) => booking.status === 'requested').length
  // Define an application value.
  const confirmedBookingCount = bookings.filter((booking) => booking.status === 'confirmed').length
  // Define an application value.
  const paidTotal = payments.reduce((total, payment) => total + Number(payment.amount), 0)

  // Define a reusable function.
  async function submitLogin(event) {
    event.preventDefault()
    // Update React state.
    setError('')
    // Update React state.
    setNotice('')
    // Try the operation and capture any failure.
    // Attempt this operation.
    try {
      // Define an application value.
      const result = await api.post('login.php', { email, password })
      // Update React state.
      setUser(result.user)
      // Update React state.
      setPassword('')
    } catch (e) {
      // Update React state.
      setError(messageOf(e))
    }
  }

  // Define a reusable function.
  async function logout() {
    // Update React state.
    setError('')
    // Try the operation and capture any failure.
    // Attempt this operation.
    try {
      // Wait for the asynchronous result.
      await api.del('login.php')
      // Update React state.
      setUser(null)
      // Update React state.
      setSpaces([])
      // Update React state.
      setBookings([])
      // Update React state.
      setPayments([])
      // Update React state.
      setEditor(null)
      // Update React state.
      setNotice('')
    } catch (e) {
      // Update React state.
      setError(messageOf(e))
    }
  }

  // Define a reusable function.
  async function saveSpace(event) {
    event.preventDefault()
    // Define an application value.
    const { value, id } = editor
    // Try the operation and capture any failure.
    // Attempt this operation.
    try {
      // Check whether this condition is true.
      if (id) await api.put(`ad_spaces.php?id=${id}`, value)
      // Handle the fallback behavior.
      else await api.post('ad_spaces.php', value)
      // Update React state.
      setEditor(null)
      // Update React state.
      setNotice(id ? 'Ad space updated.' : 'Ad space added.')
      // Wait for the asynchronous result.
      await loadData()
    } catch (e) {
      // Update React state.
      setError(messageOf(e))
    }
  }

  // Define a reusable function.
  async function saveBooking(event) {
    event.preventDefault()
    // Define an application value.
    const { value, id } = editor
    // Try the operation and capture any failure.
    // Attempt this operation.
    try {
      // Check whether this condition is true.
      if (id) await api.put(`bookings.php?id=${id}`, value)
      // Handle the fallback behavior.
      else await api.post('bookings.php', value)
      // Update React state.
      setEditor(null)
      // Update React state.
      setNotice(id ? 'Booking updated.' : 'Booking request submitted.')
      // Wait for the asynchronous result.
      await loadData()
    } catch (e) {
      // Update React state.
      setError(messageOf(e))
    }
  }

  // Define a reusable function.
  async function savePayment(event) {
    event.preventDefault()
    // Define an application value.
    const { value, id } = editor
    // Define an application value.
    const payload = {
      ...value,
      paid_at: value.paid_at ? `${value.paid_at.replace('T', ' ')}:00` : undefined,
    }
    // Try the operation and capture any failure.
    // Attempt this operation.
    try {
      // Check whether this condition is true.
      if (id) {
        delete payload.booking_id
        // Wait for the asynchronous result.
        await api.put(`payments.php?id=${id}`, payload)
      } else {
        // Wait for the asynchronous result.
        await api.post('payments.php', payload)
      }
      // Update React state.
      setEditor(null)
      // Update React state.
      setNotice(id ? 'Payment updated.' : 'Payment recorded.')
      // Wait for the asynchronous result.
      await loadData()
    } catch (e) {
      // Update React state.
      setError(messageOf(e))
    }
  }

  // Define a reusable function.
  async function remove(resource, id) {
    // Define an application value.
    const label = resource === 'ad_spaces' ? 'ad space' : resource.slice(0, -1)
    // Check whether this condition is true.
    if (!window.confirm(`Delete this ${label}?`)) return
    // Try the operation and capture any failure.
    // Attempt this operation.
    try {
      // Wait for the asynchronous result.
      await api.del(`${resource}.php?id=${id}`)
      // Update React state.
      setNotice(`${label[0].toUpperCase()}${label.slice(1)} deleted.`)
      // Wait for the asynchronous result.
      await loadData()
    } catch (e) {
      // Update React state.
      setError(messageOf(e))
    }
  }

  // Define a reusable function.
  function startEditor(kind, value = null) {
    // Update React state.
    setError('')
    // Update React state.
    setNotice('')
    // Define an application value.
    const defaults = kind === 'space' ? emptySpace : kind === 'booking' ? emptyBooking : emptyPayment
    // Define an application value.
    const formValue = value
      ? { ...value }
      : { ...defaults, ...(kind === 'payment' ? { paid_at: new Date().toISOString().slice(0, 16) } : {}) }
    // Check whether this condition is true.
    if (kind === 'payment' && formValue.paid_at) formValue.paid_at = formatDateTime(formValue.paid_at)
    // Update React state.
    setEditor({ kind, id: value?.id || null, value: formValue })
  }

  // Define a reusable function.
  function updateEditor(field, value) {
    // Update React state.
    setEditor((current) => ({ ...current, value: { ...current.value, [field]: value } }))
  }

  // Define a reusable function.
  function changeTab(tab) {
    // Update React state.
    setActiveTab(tab)
    // Update React state.
    setSearch('')
    // Update React state.
    setPage(0)
    // Update React state.
    setEditor(null)
    // Update React state.
    setError('')
    // Update React state.
    setNotice('')
  }

  // Check whether this condition is true.
  if (checkingSession) {
    {/* Return the value produced by this function. */}
    // Return the function result.
    return <main className="loading-screen">Loading AnunsyoTanaw…</main>
  }

  // Check whether this condition is true.
  if (!user) {
    // Return the function result.
    return (
      <main className="login-page">
        <section className="login-card">
          <div className="brand-mark">AT</div>
          <p className="eyebrow">AD SPACE RENTAL</p>
          <h1>AnunsyoTanaw</h1>
          <p className="subheading">Sign in to manage advertising spaces and bookings.</p>
          {error && <div className="alert error" role="alert">{error}</div>}
          <form onSubmit={submitLogin} className="form-stack">
            <label>Email
              <input type="email" autoComplete="username" value={email} onChange={(e) => setEmail(e.target.value)} required />
            </label>
            <label>Password
              <input type="password" autoComplete="current-password" value={password} onChange={(e) => setPassword(e.target.value)} required />
            </label>
            <button type="submit" className="primary full-width">Sign in</button>
          </form>
          <div className="demo-accounts">
            <h2>Demo accounts</h2>
            <p><strong>Sales staff</strong><span>staff@example.test / demo123</span></p>
            <p><strong>Advertiser</strong><span>advertiser1@example.test / demo123</span></p>
          </div>
          <p className="login-footnote">Sample credentials for testing only.</p>
        </section>
      </main>
    )
  }

  // Return the function result.
  return (
    <div className="app-shell">
      <header className="topbar">
        <a className="brand" href="#" onClick={(event) => event.preventDefault()}>
          <span className="brand-mark small">AT</span>
          <span><strong>AnunsyoTanaw</strong><small>Ad Space Rental</small></span>
        </a>
        <div className="account">
          <span className="avatar">{user.full_name?.slice(0, 1) || 'U'}</span>
          <span className="account-name"><strong>{user.full_name}</strong><small>{isStaff ? 'Sales staff' : 'Advertiser'}</small></span>
          <button className="button-light" onClick={logout}>Log out</button>
        </div>
      </header>

      <main className="content">
        {isStaging && <div className="staging-banner">STAGING · This is your dev branch, not the released version.</div>}
        <section className="welcome">
          <div>
            <p className="eyebrow">ANUNSYOTANAW · OVERVIEW</p>
            <h1>Good day, {user.full_name?.split(' ')[0]}.</h1>
            <p className="subheading">{isStaff ? 'Manage spaces, booking requests, and payments.' : 'Explore spaces and keep track of your booking requests.'}</p>
          </div>
          <button className="hero-refresh" onClick={loadData} disabled={loading}>
            <span aria-hidden="true">↻</span>{loading ? 'Refreshing…' : 'Refresh data'}
          </button>
        </section>

        <section className="stats-grid" aria-label="Account overview">
          <article className="stat-card">
            <span className="stat-icon stat-icon-green" aria-hidden="true">A</span>
            <div><p>Available spaces</p><strong>{availableSpaceCount}</strong><small>of {spaces.length} total</small></div>
          </article>
          <article className="stat-card">
            <span className="stat-icon stat-icon-amber" aria-hidden="true">◷</span>
            <div><p>Pending bookings</p><strong>{requestedBookingCount}</strong><small>awaiting review</small></div>
          </article>
          <article className="stat-card">
            <span className="stat-icon stat-icon-blue" aria-hidden="true">✓</span>
            <div><p>Confirmed bookings</p><strong>{confirmedBookingCount}</strong><small>active reservations</small></div>
          </article>
          <article className="stat-card">
            <span className="stat-icon stat-icon-violet" aria-hidden="true">₱</span>
            <div><p>Payments recorded</p><strong className="stat-amount">{compactCurrency(paidTotal)}</strong><small>{payments.length} {payments.length === 1 ? 'payment' : 'payments'}</small></div>
          </article>
        </section>

        <nav className="tabs" aria-label="Dashboard sections">
          {[['spaces', 'Ad spaces'], ['bookings', 'Bookings'], ['payments', 'Payments']].map(([tab, label]) => (
            <button key={tab} className={activeTab === tab ? 'tab active' : 'tab'} onClick={() => changeTab(tab)}>
              {label}<span>{tab === 'spaces' ? spaces.length : tab === 'bookings' ? bookings.length : payments.length}</span>
            </button>
          ))}
        </nav>

        {error && <div className="alert error" role="alert">{error}<button onClick={() => setError('')} aria-label="Dismiss error">×</button></div>}
        {notice && <div className="alert success" role="status">{notice}<button onClick={() => setNotice('')} aria-label="Dismiss message">×</button></div>}

        <section className="panel">
          <div className="panel-heading">
            <div>
              <h2>{activeTab === 'spaces' ? 'Advertising spaces' : activeTab === 'bookings' ? 'Bookings' : 'Payments'}</h2>
              <p>{activeTab === 'spaces' ? 'Browse locations and monthly rates.' : activeTab === 'bookings' ? 'Review booking details and current status.' : 'Payments recorded for bookings.'}</p>
            </div>
            {((activeTab === 'spaces' && isStaff) || (activeTab === 'bookings' && !isStaff) || (activeTab === 'payments' && isStaff)) && (
              <button className="primary" onClick={() => startEditor(activeTab === 'spaces' ? 'space' : activeTab === 'bookings' ? 'booking' : 'payment')}>
                + {activeTab === 'spaces' ? 'Add space' : activeTab === 'bookings' ? 'Request booking' : 'Record payment'}
              </button>
            )}
          </div>

          {editor && (
            <form className="editor form-stack" onSubmit={editor.kind === 'space' ? saveSpace : editor.kind === 'booking' ? saveBooking : savePayment}>
              <div className="editor-heading">
                <h3>{editor.id ? `Edit ${editor.kind}` : editor.kind === 'booking' ? 'Request a booking' : `Add ${editor.kind}`}</h3>
                <button type="button" className="icon-button" onClick={() => setEditor(null)} aria-label="Close form">×</button>
              </div>
              {editor.kind === 'space' && (
                <div className="form-grid">
                  <label>Location<input value={editor.value.location} onChange={(e) => updateEditor('location', e.target.value)} maxLength={200} required /></label>
                  <label>Size<input value={editor.value.size} onChange={(e) => updateEditor('size', e.target.value)} maxLength={100} placeholder="e.g. 2m x 1m" required /></label>
                  <label>Monthly rate (PHP)<input type="number" min="0" step="0.01" value={editor.value.monthly_rate} onChange={(e) => updateEditor('monthly_rate', e.target.value)} required /></label>
                  <label>Status<select value={editor.value.status} onChange={(e) => updateEditor('status', e.target.value)}><option value="available">Available</option><option value="occupied">Occupied</option><option value="maintenance">Maintenance</option></select></label>
                </div>
              )}
              {editor.kind === 'booking' && (
                <div className="form-grid">
                  <label>Ad space<select value={editor.value.ad_space_id} onChange={(e) => updateEditor('ad_space_id', e.target.value)} required>
                    <option value="">Select a space</option>
                    {spaces.filter((space) => isStaff || space.status === 'available').map((space) => <option key={space.id} value={space.id}>{space.location} · {currency(space.monthly_rate)}/month</option>)}
                  </select></label>
                  <label>Start date<input type="date" value={editor.value.start_date} onChange={(e) => updateEditor('start_date', e.target.value)} required /></label>
                  <label>End date<input type="date" value={editor.value.end_date} onChange={(e) => updateEditor('end_date', e.target.value)} required /></label>
                  {isStaff && <label>Status<select value={editor.value.status} onChange={(e) => updateEditor('status', e.target.value)}><option value="requested">Requested</option><option value="confirmed">Confirmed</option><option value="cancelled">Cancelled</option></select></label>}
                </div>
              )}
              {editor.kind === 'payment' && (
                <div className="form-grid">
                  {!editor.id && <label>Booking<select value={editor.value.booking_id} onChange={(e) => updateEditor('booking_id', e.target.value)} required>
                    <option value="">Select a booking</option>
                    {bookings.filter((booking) => booking.status !== 'cancelled').map((booking) => <option key={booking.id} value={booking.id}>#{booking.id} · {booking.ad_space_location} · {booking.advertiser_name}</option>)}
                  </select></label>}
                  <label>Amount (PHP)<input type="number" min="0.01" step="0.01" value={editor.value.amount} onChange={(e) => updateEditor('amount', e.target.value)} required /></label>
                  <label>Payment method<select value={editor.value.payment_method} onChange={(e) => updateEditor('payment_method', e.target.value)}><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="gcash">GCash</option><option value="other">Other</option></select></label>
                  <label>Paid at<input type="datetime-local" value={editor.value.paid_at} onChange={(e) => updateEditor('paid_at', e.target.value)} /></label>
                </div>
              )}
              <div className="form-actions"><button type="submit" className="primary">{editor.id ? 'Save changes' : 'Submit'}</button><button type="button" className="button-light" onClick={() => setEditor(null)}>Cancel</button></div>
            </form>
          )}

          <div className="table-tools">
            <label className="search-box"><span>⌕</span><input aria-label="Search records" placeholder={`Search ${activeTab}…`} value={search} onChange={(e) => { setSearch(e.target.value); setPage(0) }} /></label>
            <span className="result-count">{rows.length} {rows.length === 1 ? 'record' : 'records'}</span>
          </div>
          <div className="table-scroll">
            {activeTab === 'spaces' && <table>
              <thead><tr><th>Location</th><th>Size</th><th>Monthly rate</th><th>Status</th>{isStaff && <th>Actions</th>}</tr></thead>
              <tbody>{visibleRows.map((space) => <tr key={space.id}>
                <td data-label="Location"><strong>{space.location}</strong></td><td data-label="Size">{space.size}</td><td data-label="Monthly rate">{currency(space.monthly_rate)}</td><td data-label="Status"><Status value={space.status} /></td>
                {isStaff && <td data-label="Actions"><div className="row-actions"><button className="text-button" onClick={() => startEditor('space', space)}>Edit</button><button className="text-button danger-text" onClick={() => remove('ad_spaces', space.id)}>Delete</button></div></td>}
              </tr>)}</tbody>
            </table>}
            {activeTab === 'bookings' && <table>
              <thead><tr><th>Ad space</th>{isStaff && <th>Advertiser</th>}<th>Booking dates</th><th>Fee</th><th>Status</th>{isStaff && <th>Actions</th>}</tr></thead>
              <tbody>{visibleRows.map((booking) => <tr key={booking.id}>
                <td data-label="Ad space"><strong>{booking.ad_space_location}</strong><small className="cell-subtitle">Booking #{booking.id}</small></td>
                {isStaff && <td data-label="Advertiser">{booking.advertiser_name}</td>}
                <td data-label="Booking dates">{booking.start_date} – {booking.end_date}</td><td data-label="Fee">{currency(booking.fee)}</td><td data-label="Status"><Status value={booking.status} /></td>
                {isStaff && <td data-label="Actions"><div className="row-actions"><button className="text-button" onClick={() => startEditor('booking', booking)}>Edit</button><button className="text-button danger-text" onClick={() => remove('bookings', booking.id)}>Delete</button></div></td>}
              </tr>)}</tbody>
            </table>}
            {activeTab === 'payments' && <table>
              <thead><tr><th>Booking</th><th>Amount</th><th>Paid at</th><th>Method</th>{isStaff && <th>Actions</th>}</tr></thead>
              <tbody>{visibleRows.map((payment) => {
                // Define an application value.
                const booking = bookings.find((item) => Number(item.id) === Number(payment.booking_id))
                {/* Return the value produced by this function. */}
                // Return the function result.
                return <tr key={payment.id}>
                  <td data-label="Booking"><strong>#{payment.booking_id}</strong><small className="cell-subtitle">{booking?.ad_space_location || 'Booking details unavailable'}</small></td><td data-label="Amount">{currency(payment.amount)}</td><td data-label="Paid at">{payment.paid_at}</td><td data-label="Method">{payment.payment_method.replace('_', ' ')}</td>
                  {isStaff && <td data-label="Actions"><div className="row-actions"><button className="text-button" onClick={() => startEditor('payment', payment)}>Edit</button><button className="text-button danger-text" onClick={() => remove('payments', payment.id)}>Delete</button></div></td>}
                </tr>
              })}</tbody>
            </table>}
            {loading && <div className="empty-state">Loading records…</div>}
            {!loading && rows.length === 0 && <div className="empty-state">{search ? 'No matching records found.' : 'No records yet.'}</div>}
          </div>
          {rows.length > pageSize && <div className="pagination">
            <span>Page {page + 1} of {pageCount}</span>
            <div><button className="button-light" disabled={page === 0} onClick={() => setPage(page - 1)}>Previous</button><button className="button-light" disabled={page + 1 >= pageCount} onClick={() => setPage(page + 1)}>Next</button></div>
          </div>}
          <p className="panel-footnote">Booking availability and fees are verified by the server when you submit a request.</p>
        </section>
        <footer className="footer">AnunsyoTanaw · Sample data for IT304</footer>
      </main>
    </div>
  )
}


