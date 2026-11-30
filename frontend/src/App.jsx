import { useEffect, useMemo, useState } from 'react'
import { api } from './api.js'

const pageSize = 20
const isStaging = window.location.hostname.includes('-dev.')
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })
const compactMoney = new Intl.NumberFormat('en-PH', {
  style: 'currency',
  currency: 'PHP',
  notation: 'compact',
  maximumFractionDigits: 1,
})
const emptySpace = { location: '', size: '', monthly_rate: '', status: 'available' }
const emptyBooking = { ad_space_id: '', start_date: '', end_date: '', status: 'requested' }
const emptyPayment = { booking_id: '', amount: '', paid_at: '', payment_method: 'cash' }

function messageOf(error) {
  return error instanceof Error ? error.message : 'Something went wrong. Please try again.'
}

function currency(value) {
  return money.format(Number(value) || 0)
}

function compactCurrency(value) {
  return compactMoney.format(Number(value) || 0)
}

function formatDateTime(value) {
  return value ? value.replace(' ', 'T').slice(0, 16) : ''
}

function Status({ value }) {
  return <span className={`status status-${value}`}>{value.replace('_', ' ')}</span>
}

export default function App() {
  const [user, setUser] = useState(null)
  const [checkingSession, setCheckingSession] = useState(true)
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [activeTab, setActiveTab] = useState('spaces')
  const [spaces, setSpaces] = useState([])
  const [bookings, setBookings] = useState([])
  const [payments, setPayments] = useState([])
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(0)
  const [editor, setEditor] = useState(null)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [loading, setLoading] = useState(false)

  const isStaff = user?.role === 'sales_staff'

  useEffect(() => {
    api.get('login.php')
      .then(({ user: sessionUser }) => setUser(sessionUser))
      .catch((e) => {
        if (e.message !== 'Authentication required') setError(messageOf(e))
      })
      .finally(() => setCheckingSession(false))
  }, [])

  async function loadData() {
    setLoading(true)
    setError('')
    try {
      const [nextSpaces, nextBookings, nextPayments] = await Promise.all([
        api.get('ad_spaces.php'),
        api.get('bookings.php'),
        api.get('payments.php'),
      ])
      setSpaces(nextSpaces)
      setBookings(nextBookings)
      setPayments(nextPayments)
    } catch (e) {
      setError(messageOf(e))
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    if (user) loadData()
  }, [user])

  const rows = useMemo(() => {
    const query = search.trim().toLowerCase()
    if (activeTab === 'spaces') {
      return spaces.filter((space) => `${space.location} ${space.size} ${space.status}`.toLowerCase().includes(query))
    }
    if (activeTab === 'bookings') {
      return bookings.filter((booking) =>
        `${booking.ad_space_location} ${booking.advertiser_name} ${booking.status} ${booking.start_date} ${booking.end_date}`
          .toLowerCase().includes(query),
      )
    }
    return payments.filter((payment) => {
      const booking = bookings.find((item) => Number(item.id) === Number(payment.booking_id))
      return `${booking?.ad_space_location || ''} ${payment.payment_method} ${payment.amount}`.toLowerCase().includes(query)
    })
  }, [activeTab, spaces, bookings, payments, search])

  const pageCount = Math.max(1, Math.ceil(rows.length / pageSize))
  const visibleRows = rows.slice(page * pageSize, (page + 1) * pageSize)
  const availableSpaceCount = spaces.filter((space) => space.status === 'available').length
  const requestedBookingCount = bookings.filter((booking) => booking.status === 'requested').length
  const confirmedBookingCount = bookings.filter((booking) => booking.status === 'confirmed').length
  const paidTotal = payments.reduce((total, payment) => total + Number(payment.amount), 0)

  async function submitLogin(event) {
    event.preventDefault()
    setError('')
    setNotice('')
    try {
      const result = await api.post('login.php', { email, password })
      setUser(result.user)
      setPassword('')
    } catch (e) {
      setError(messageOf(e))
    }
  }

  async function logout() {
    setError('')
    try {
      await api.del('login.php')
      setUser(null)
      setSpaces([])
      setBookings([])
      setPayments([])
      setEditor(null)
      setNotice('')
    } catch (e) {
      setError(messageOf(e))
    }
  }

  async function saveSpace(event) {
    event.preventDefault()
    const { value, id } = editor
    try {
      if (id) await api.put(`ad_spaces.php?id=${id}`, value)
      else await api.post('ad_spaces.php', value)
      setEditor(null)
      setNotice(id ? 'Ad space updated.' : 'Ad space added.')
      await loadData()
    } catch (e) {
      setError(messageOf(e))
    }
  }

  async function saveBooking(event) {
    event.preventDefault()
    const { value, id } = editor
    try {
      if (id) await api.put(`bookings.php?id=${id}`, value)
      else await api.post('bookings.php', value)
      setEditor(null)
      setNotice(id ? 'Booking updated.' : 'Booking request submitted.')
      await loadData()
    } catch (e) {
      setError(messageOf(e))
    }
  }

  async function savePayment(event) {
    event.preventDefault()
    const { value, id } = editor
    const payload = {
      ...value,
      paid_at: value.paid_at ? `${value.paid_at.replace('T', ' ')}:00` : undefined,
    }
    try {
      if (id) {
        delete payload.booking_id
        await api.put(`payments.php?id=${id}`, payload)
      } else {
        await api.post('payments.php', payload)
      }
      setEditor(null)
      setNotice(id ? 'Payment updated.' : 'Payment recorded.')
      await loadData()
    } catch (e) {
      setError(messageOf(e))
    }
  }

  async function remove(resource, id) {
    const label = resource === 'ad_spaces' ? 'ad space' : resource.slice(0, -1)
    if (!window.confirm(`Delete this ${label}?`)) return
    try {
      await api.del(`${resource}.php?id=${id}`)
      setNotice(`${label[0].toUpperCase()}${label.slice(1)} deleted.`)
      await loadData()
    } catch (e) {
      setError(messageOf(e))
    }
  }

  function startEditor(kind, value = null) {
    setError('')
    setNotice('')
    const defaults = kind === 'space' ? emptySpace : kind === 'booking' ? emptyBooking : emptyPayment
    const formValue = value
      ? { ...value }
      : { ...defaults, ...(kind === 'payment' ? { paid_at: new Date().toISOString().slice(0, 16) } : {}) }
    if (kind === 'payment' && formValue.paid_at) formValue.paid_at = formatDateTime(formValue.paid_at)
    setEditor({ kind, id: value?.id || null, value: formValue })
  }

  function updateEditor(field, value) {
    setEditor((current) => ({ ...current, value: { ...current.value, [field]: value } }))
  }

  function changeTab(tab) {
    setActiveTab(tab)
    setSearch('')
    setPage(0)
    setEditor(null)
    setError('')
    setNotice('')
  }

  if (checkingSession) {
    return <main className="loading-screen">Loading AnunsyoTanaw…</main>
  }

  if (!user) {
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
                const booking = bookings.find((item) => Number(item.id) === Number(payment.booking_id))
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
