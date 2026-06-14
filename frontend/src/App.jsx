import { useEffect, useMemo, useRef, useState } from 'react'
import './App.css'

const DEFAULT_TABS = ['Current', 'Archives', 'About']

const getInitials = (name = 'U') => {
  const initials = name
    .split(' ')
    .map((part) => part.trim()[0])
    .filter(Boolean)
    .slice(0, 2)
    .join('')
  return initials || 'U'
}

function Avatar({ initials, size = 'md' }) {
  const sizes = { sm: 'w-8 h-8 text-xs', md: 'w-10 h-10 text-sm', lg: 'w-14 h-14 text-base' }
  return (
    <div className={`${sizes[size]} bg-indigo-600 rounded-full flex items-center justify-center text-white font-semibold flex-shrink-0`}>
      {initials}
    </div>
  )
}

function ArticleCard({ article }) {
  const [expanded, setExpanded] = useState(false)
  return (
    <article className="bg-white border border-slate-200 rounded-xl p-6 hover:shadow-md transition-shadow duration-200 group">
      <div className="flex items-start justify-between gap-4 mb-3">
        <span className="inline-block text-xs font-semibold tracking-widest uppercase text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full">
          {article.category}
        </span>
        <span className="text-xs text-slate-400 whitespace-nowrap">pp. {article.pages}</span>
      </div>
      <h3 className="text-lg font-semibold text-slate-900 leading-snug mb-2 group-hover:text-indigo-700 transition-colors" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>
        {article.title}
      </h3>
      <p className="text-sm text-slate-500 mb-3 italic">{article.authors}</p>
      <p className={`text-sm text-slate-600 leading-relaxed mb-4 ${!expanded ? 'line-clamp-2' : ''}`}>
        {article.abstract}
      </p>
      <div className="flex items-center justify-between flex-wrap gap-3">
        <div className="flex flex-wrap gap-2">
          {(article.tags || []).map((t) => (
            <span key={t} className="text-xs text-slate-500 bg-slate-100 px-2 py-0.5 rounded">{t}</span>
          ))}
        </div>
        <div className="flex items-center gap-3">
          <button
            onClick={() => setExpanded(!expanded)}
            className="text-xs text-indigo-600 hover:text-indigo-800 font-medium transition-colors"
          >
            {expanded ? 'Less ↑' : 'Abstract ↓'}
          </button>
          <a href={article.url} className="text-xs bg-indigo-600 text-white px-3 py-1.5 rounded-lg hover:bg-indigo-700 transition-colors font-medium">
            Full Text
          </a>
        </div>
      </div>
      {article.doi && <p className="text-xs text-slate-400 mt-3 font-mono">DOI: {article.doi}</p>}
    </article>
  )
}

function CurrentContent({ currentIssue, articles }) {
  const totalPages = articles
    .map((article) => article.pages || '')
    .join(', ')
    .replace(/\s+/g, ' ')
    .trim()

  return (
    <div>
      {/* Issue Banner */}
      <div className="bg-gradient-to-r from-indigo-950 to-indigo-800 rounded-2xl p-8 mb-8 text-white relative overflow-hidden">
        <div className="absolute inset-0 opacity-10" style={{backgroundImage: 'radial-gradient(circle at 70% 50%, #6366f1 0%, transparent 60%)'}} />
        <div className="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
          <div>
            <p className="text-indigo-300 text-xs tracking-widest uppercase font-semibold mb-1">Current Issue</p>
            <h2 className="text-2xl font-bold mb-1" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>
              {currentIssue.identification}
            </h2>
            <p className="text-indigo-200 text-sm">{currentIssue.metaLine}</p>
          </div>
          <div className="flex gap-3">
            <div className="text-center bg-white/10 rounded-xl px-5 py-3">
              <p className="text-2xl font-bold">{articles.length}</p>
              <p className="text-xs text-indigo-300 mt-0.5">Articles</p>
            </div>
            <div className="text-center bg-white/10 rounded-xl px-5 py-3">
              <p className="text-2xl font-bold">{currentIssue.publishedLabel || '-'}</p>
              <p className="text-xs text-indigo-300 mt-0.5">Published</p>
            </div>
            <div className="text-center bg-white/10 rounded-xl px-5 py-3">
              <p className="text-2xl font-bold">{totalPages ? 'TOC' : '-'}</p>
              <p className="text-xs text-indigo-300 mt-0.5">Contents</p>
            </div>
          </div>
        </div>
      </div>

      {/* Articles */}
      <div className="flex items-center justify-between mb-5">
        <h3 className="text-sm font-semibold tracking-widest uppercase text-slate-400">Published Articles</h3>
        <div className="flex gap-2">
          <button className="text-xs text-slate-600 border border-slate-200 px-3 py-1.5 rounded-lg hover:bg-slate-50 transition-colors">
            Filter by Field
          </button>
          <button className="text-xs text-slate-600 border border-slate-200 px-3 py-1.5 rounded-lg hover:bg-slate-50 transition-colors">
            Sort ↕
          </button>
        </div>
      </div>
      <div className="flex flex-col gap-4">{articles.map((a) => <ArticleCard key={a.id} article={a} />)}</div>
    </div>
  )
}

function ArchivesContent({ archives }) {
  const initialYear = archives[0]?.year ?? null
  const [openYear, setOpenYear] = useState(initialYear)
  return (
    <div>
      <div className="mb-8">
        <h2 className="text-2xl font-bold text-slate-900 mb-1" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>Issue Archives</h2>
        <p className="text-slate-500 text-sm">Browse all published volumes and issues.</p>
      </div>
      {/* Search bar */}
      <div className="relative mb-8">
        <input
          type="text"
          placeholder="Search archives by title, author, or keyword…"
          className="w-full border border-slate-200 rounded-xl px-5 py-3 pl-10 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-400 bg-white"
        />
        <svg className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
        </svg>
      </div>
      {/* Year groups */}
      <div className="space-y-4">
        {archives.map(({ year, issues }) => (
          <div key={year} className="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <button
              className="w-full flex items-center justify-between px-6 py-4 hover:bg-slate-50 transition-colors"
              onClick={() => setOpenYear(openYear === year ? null : year)}
            >
              <div className="flex items-center gap-3">
                <span className="text-lg font-bold text-slate-800" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>{year}</span>
                <span className="text-xs text-slate-400 bg-slate-100 px-2 py-0.5 rounded">{issues.length} issues</span>
              </div>
              <svg
                className={`w-4 h-4 text-slate-400 transition-transform duration-200 ${openYear === year ? 'rotate-180' : ''}`}
                fill="none" viewBox="0 0 24 24" stroke="currentColor"
              >
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            {openYear === year && (
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 px-6 pb-5 pt-1">
                {issues.map(issue => (
                  <a
                    key={issue.num}
                    href={issue.url}
                    className="flex items-center justify-between p-4 rounded-lg border border-slate-100 hover:border-indigo-300 hover:bg-indigo-50 transition-all group"
                  >
                    <div>
                      <p className="text-sm font-semibold text-slate-700 group-hover:text-indigo-700">{issue.title}</p>
                      <p className="text-xs text-slate-400 mt-0.5">Vol. {issue.vol}, No. {issue.num} · {issue.count} articles</p>
                    </div>
                    <svg className="w-4 h-4 text-slate-300 group-hover:text-indigo-400 transition-colors flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                    </svg>
                  </a>
                ))}
              </div>
            )}
          </div>
        ))}
      </div>
    </div>
  )
}

function AboutSection({ about, teamMembers }) {
  const journalPrinciples = [
    {
      title: 'We leverage peer review and make it the centerpiece of the journal.',
      paragraphs: [
        'Have you ever tried to read a peer review in a traditional journal (if it is available)? Can you tell if there is consensus among reviewers? It is a disorganized mess that lacks structure, making it essentially inaccessible to the reader.',
        'At Scapuch, we use an extensive and organized reviewing rubric so that every aspect of the paper is evaluated by at least three reviewers. This allows for consistent review and quantifiable metrics so readers can easily identify the value of a paper in terms of quality, novelty, relevance, and presentation. Readers also get an appreciation for how reviewers agreed or disagreed on each of these metrics.',
      ],
    },
    {
      title: 'We do not reject papers.',
      paragraphs: [
        'At Scapuch, our mission is to remove bias in the selection of manuscripts "worthy" of publication. The following comment from one of our surveys sums it up best: "I can tell you that we are all exhausted from what has become an extremely inefficient, subjective, arbitrary, conflict-laden and not always competent publication process. I have gone through publications that involved 8 reviewers where a paper ended up getting rejected with a single reviewer objecting and 7 in favor of publication after almost 2 years of editorial indecision. I do not want to do this anymore. It takes the fun out of science for me."',
        "We believe the reviewers' comments and scores should do the talking, not the journal editor.",
      ],
    },
    {
      title: 'We value peer reviewers.',
      paragraphs: [
        'Generating high-quality and extensive peer review requires subject matter experts who spend on average 5+ hours on this process. It is an insult that they are not properly compensated for their efforts.',
        "At Scapuch, we do not offer reviewer badges or publication discounts. We financially compensate peer reviewers.",
      ],
      bullets: [
        'Higher quality peer reviews',
        'Greater selection of expert peer reviewers',
        'Better control over the peer review process',
        'Timely return of peer reviews',
        'Satisfaction knowing that we have done the right thing',
      ],
    },
    {
      title: 'We democratize the peer review process.',
      paragraphs: [
        'The majority of the scientific literature is published in English, but the majority of science is conducted in non-English countries. Furthermore, most peer review is conducted by English-speaking scientists, leaving non-native English speakers out of a critical step in the scientific process.',
        'By using a standardized and scaled reviewing rubric, we are reducing language barriers to peer review and incorporating more diversity and equitability into the scientific process.',
      ],
    },
    {
      title: 'Authors maintain all rights.',
      paragraphs: [
        'At Scapuch, we believe that scientists who generated the work should ultimately be the owners of the work. Authors can do as they please with their peer-reviewed manuscript, even if that means taking the reviews elsewhere or not publishing in our journal.',
      ],
    },
  ]

  return (
    <div>
      {/* Mission */}
      <div className="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-8 mb-8">
        <p className="text-indigo-400 text-xs font-semibold tracking-widest uppercase mb-2">About the Journal</p>
        <h2 className="text-2xl font-bold leading-snug mb-4" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>
          {about.heading}
        </h2>
        <p className="text-slate-300 text-sm leading-relaxed max-w-2xl">
          {about.description}
        </p>
        <div className="flex flex-wrap gap-6 mt-6">
          {(about.stats || []).map(({ value, label }) => (
            <div key={label}>
              <p className="text-2xl font-bold text-white">{value}</p>
              <p className="text-xs text-slate-400">{label}</p>
            </div>
          ))}
        </div>
      </div>

      <div className="bg-white border border-slate-200 rounded-2xl p-8 mb-8">
        <p className="text-indigo-600 text-xs font-semibold tracking-widest uppercase mb-2">About the Journal</p>
        <h3 className="text-2xl font-bold text-slate-900 mb-4" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>
          Our aim is to significantly improve the way science is disseminated.
        </h3>
        <p className="text-slate-600 text-sm leading-relaxed mb-4">
          Our aim is to significantly improve the way science is disseminated by disrupting the traditional journal impact factor style of scientific publishing.
        </p>
        <p className="text-slate-600 text-sm leading-relaxed mb-6">
          At Scapuch (Scientific Authors Publishing Clearing House), we believe transparent, equitable, and thorough peer review is the cornerstone for healthy, sustainable, and productive scientific progress.
        </p>
        <div className="space-y-6">
          {journalPrinciples.map((section) => (
            <section key={section.title}>
              <h4 className="text-base font-semibold text-slate-900 mb-2">{section.title}</h4>
              <div className="space-y-3">
                {section.paragraphs.map((paragraph) => (
                  <p key={paragraph} className="text-sm text-slate-600 leading-relaxed">
                    {paragraph}
                  </p>
                ))}
              </div>
              {section.bullets?.length ? (
                <ul className="list-disc pl-5 mt-3 space-y-1.5 text-sm text-slate-600">
                  {section.bullets.map((bullet) => (
                    <li key={bullet}>{bullet}</li>
                  ))}
                </ul>
              ) : null}
            </section>
          ))}
        </div>
      </div>

      {/* Scope */}
      <div className="grid md:grid-cols-2 gap-6 mb-8">
        <div className="bg-white border border-slate-200 rounded-xl p-6">
          <div className="w-10 h-10 bg-indigo-100 rounded-xl flex items-center justify-center mb-4">
            <svg className="w-5 h-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
          </div>
          <h3 className="font-semibold text-slate-800 mb-2">Scope & Focus</h3>
          <p className="text-sm text-slate-500 leading-relaxed">We welcome contributions spanning life sciences, computational biology, environmental science, and clinical research. Interdisciplinary studies are especially encouraged.</p>
        </div>
        <div className="bg-white border border-slate-200 rounded-xl p-6">
          <div className="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center mb-4">
            <svg className="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <h3 className="font-semibold text-slate-800 mb-2">Peer Review Process</h3>
          <p className="text-sm text-slate-500 leading-relaxed">All submissions undergo double-blind peer review. Typical time from submission to first decision is 6–8 weeks. We are committed to transparency and scientific rigor.</p>
        </div>
        <div className="bg-white border border-slate-200 rounded-xl p-6">
          <div className="w-10 h-10 bg-amber-100 rounded-xl flex items-center justify-center mb-4">
            <svg className="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064" />
            </svg>
          </div>
          <h3 className="font-semibold text-slate-800 mb-2">Open Access</h3>
          <p className="text-sm text-slate-500 leading-relaxed">All published articles are freely available under a CC BY 4.0 license. We believe in maximizing the reach and impact of scientific findings for the global community.</p>
        </div>
        <div className="bg-white border border-slate-200 rounded-xl p-6">
          <div className="w-10 h-10 bg-rose-100 rounded-xl flex items-center justify-center mb-4">
            <svg className="w-5 h-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
          </div>
          <h3 className="font-semibold text-slate-800 mb-2">Submission Guidelines</h3>
          <p className="text-sm text-slate-500 leading-relaxed">Manuscripts should follow APA 7th edition style. Maximum length is 8,000 words for original research. Detailed author guidelines are available in the submission portal.</p>
        </div>
      </div>

      {/* Editorial Team */}
      <div>
        <h3 className="text-sm font-semibold tracking-widest uppercase text-slate-400 mb-5">Editorial Team</h3>
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
          {teamMembers.map((member) => (
            <div key={member.name} className="bg-white border border-slate-200 rounded-xl p-5 flex items-start gap-4 hover:shadow-sm transition-shadow">
              <Avatar initials={member.img || getInitials(member.name)} size="lg" />
              <div>
                <p className="font-semibold text-slate-800 text-sm leading-tight">{member.name}</p>
                <p className="text-xs text-indigo-600 font-medium mt-0.5">{member.role}</p>
                <p className="text-xs text-slate-400 mt-1">{member.institution}</p>
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  )
}

export default function App({ data }) {
  const tabs = data.tabs?.length ? data.tabs : DEFAULT_TABS
  const [activeTab, setActiveTab] = useState(tabs[0])
  const [scrolled, setScrolled] = useState(false)
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false)
  const [userMenuOpen, setUserMenuOpen] = useState(false)
  const userMenuRef = useRef(null)

  useEffect(() => {
    const handleScroll = () => setScrolled(window.scrollY > 20)
    window.addEventListener('scroll', handleScroll)
    return () => window.removeEventListener('scroll', handleScroll)
  }, [])

  useEffect(() => {
    const handleClick = (e) => {
      if (userMenuRef.current && !userMenuRef.current.contains(e.target)) {
        setUserMenuOpen(false)
      }
    }
    document.addEventListener('mousedown', handleClick)
    return () => document.removeEventListener('mousedown', handleClick)
  }, [])

  return (
    <div className="min-h-screen flex flex-col" style={{ backgroundColor: '#f8f7f4' }}>

      {/* ── HEADER ─────────────────────────────────── */}
      <header className={`sticky top-0 z-50 transition-all duration-300 ${scrolled ? 'shadow-xl' : ''}`} style={{ backgroundColor: '#0d1b2a' }}>
        {/* Top bar */}
        <div className="max-w-6xl mx-auto px-6">
          <div className="flex items-center justify-between h-16">
            {/* Logo */}
            <div className="flex items-center gap-3">
              <div className="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center flex-shrink-0">
                <svg className="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
              </div>
              <span className="text-white font-bold text-lg tracking-tight" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>
                {data.siteName}
              </span>
            </div>

            {/* Desktop right */}
            <div className="hidden md:flex items-center gap-4">
              <a href={data.submitUrl} className="text-slate-400 hover:text-slate-200 text-sm transition-colors">Submit Manuscript</a>
              <div className="w-px h-4 bg-slate-700" />
              {/* User menu */}
              <div className="relative" ref={userMenuRef}>
                <button
                  onClick={() => setUserMenuOpen(!userMenuOpen)}
                  className="flex items-center gap-2 text-slate-300 hover:text-white transition-colors group"
                >
                  <Avatar initials="U" size="sm" />
                  <span className="text-sm font-medium">{data.userMenuLabel}</span>
                  <svg className={`w-3.5 h-3.5 transition-transform duration-200 ${userMenuOpen ? 'rotate-180' : ''}`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
                  </svg>
                </button>
                {userMenuOpen && (
                  <div className="absolute right-0 top-full mt-2 w-44 bg-white rounded-xl shadow-xl border border-slate-100 py-1 z-50">
                    {(data.userMenuItems || []).map((item) => (
                      <a key={item.label} href={item.url} className="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition-colors">
                        {item.label}
                      </a>
                    ))}
                  </div>
                )}
              </div>
            </div>

            {/* Mobile hamburger */}
            <button
              className="md:hidden text-slate-400 hover:text-white p-1"
              onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
            >
              <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d={mobileMenuOpen ? "M6 18L18 6M6 6l12 12" : "M4 6h16M4 12h16M4 18h16"} />
              </svg>
            </button>
          </div>
        </div>

        {/* Nav tabs */}
        <div className="border-t border-slate-800">
          <div className="max-w-6xl mx-auto px-6">
            <nav className="hidden md:flex items-center gap-1">
              {tabs.map((tab) => (
                <button
                  key={tab}
                  onClick={() => setActiveTab(tab)}
                  className={`relative px-5 py-4 text-sm font-medium tracking-wider transition-colors duration-200 ${
                    activeTab === tab
                      ? 'text-white'
                      : 'text-slate-400 hover:text-slate-200'
                  }`}
                >
                  {tab.toUpperCase()}
                  {activeTab === tab && (
                    <span className="absolute bottom-0 left-0 right-0 h-0.5 bg-indigo-400 rounded-t" />
                  )}
                </button>
              ))}
            </nav>
            {/* Mobile nav */}
            <nav className="flex items-center gap-1 md:hidden">
              {tabs.map((tab) => (
                <button
                  key={tab}
                  onClick={() => { setActiveTab(tab); setMobileMenuOpen(false) }}
                  className={`relative px-4 py-3.5 text-xs font-medium tracking-wider transition-colors duration-200 ${
                    activeTab === tab ? 'text-white' : 'text-slate-400 hover:text-slate-200'
                  }`}
                >
                  {tab.toUpperCase()}
                  {activeTab === tab && (
                    <span className="absolute bottom-0 left-0 right-0 h-0.5 bg-indigo-400 rounded-t" />
                  )}
                </button>
              ))}
            </nav>
          </div>
        </div>
      </header>

      {/* ── HERO (Current tab only) ─────────────────── */}
      {activeTab === 'Current' && (
        <section className="bg-gradient-to-b from-slate-900 to-slate-800 text-white py-16">
          <div className="max-w-6xl mx-auto px-6 flex flex-col md:flex-row md:items-center md:justify-between gap-8">
            <div className="max-w-xl">
              <div className="flex items-center gap-2 mb-4">
                <span className="w-2 h-2 rounded-full bg-green-400 animate-pulse" />
                <span className="text-green-400 text-xs font-semibold tracking-widest uppercase">Now Publishing</span>
              </div>
              <h1 className="text-4xl font-bold leading-tight mb-4" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>
                {data.hero.title}
              </h1>
              <p className="text-slate-300 text-base leading-relaxed mb-6">
                {data.hero.description}
              </p>
              <div className="flex gap-3 flex-wrap">
                <a href={data.submitUrl} className="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
                  {data.hero.primaryCtaLabel}
                </a>
                <a href={data.guidelinesUrl} className="border border-slate-600 hover:border-slate-400 text-slate-300 hover:text-white text-sm font-medium px-5 py-2.5 rounded-xl transition-colors">
                  {data.hero.secondaryCtaLabel}
                </a>
              </div>
            </div>
            <div className="flex gap-4 flex-shrink-0">
              {(data.hero.stats || []).map(({ value, sub }) => (
                <div key={sub} className="bg-white/5 border border-white/10 rounded-2xl px-6 py-5 text-center backdrop-blur-sm">
                  <p className="text-2xl font-bold text-white">{value}</p>
                  <p className="text-xs text-slate-400 mt-1 whitespace-nowrap">{sub}</p>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* ── MAIN CONTENT ───────────────────────────── */}
      <main className="flex-1 max-w-6xl mx-auto w-full px-6 py-10">
        {activeTab === 'Current' && <CurrentContent currentIssue={data.currentIssue} articles={data.articles} />}
        {activeTab === 'Archives' && <ArchivesContent archives={data.archives} />}
        {activeTab === 'About' && <AboutSection about={data.about} teamMembers={data.teamMembers} />}
      </main>

      {/* ── FOOTER ─────────────────────────────────── */}
      <footer className="bg-slate-900 text-slate-400 mt-auto">
        <div className="max-w-6xl mx-auto px-6 py-12">
          <div className="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
            {/* Brand */}
            <div className="md:col-span-2">
              <div className="flex items-center gap-3 mb-4">
                <div className="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center">
                  <svg className="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                  </svg>
                </div>
                <span className="text-white font-bold text-lg" style={{ fontFamily: "'Playfair Display', Georgia, serif" }}>{data.siteName}</span>
              </div>
              <p className="text-sm leading-relaxed max-w-xs mb-4">
                {data.footer.description}
              </p>
              {data.footer.issn && <p className="text-xs">{data.footer.issn}</p>}
            </div>

            {/* Quick links */}
            <div>
              <h4 className="text-white text-xs font-semibold tracking-widest uppercase mb-4">Navigate</h4>
              <ul className="space-y-2.5">
                {(data.footer.navigateLinks || []).map((link) => (
                  <li key={link.label}>
                    <a href={link.url} className="text-sm hover:text-indigo-400 transition-colors">{link.label}</a>
                  </li>
                ))}
              </ul>
            </div>

            {/* Policies */}
            <div>
              <h4 className="text-white text-xs font-semibold tracking-widest uppercase mb-4">Policies</h4>
              <ul className="space-y-2.5">
                {(data.footer.policyLinks || []).map((link) => (
                  <li key={link.label}>
                    <a href={link.url} className="text-sm hover:text-indigo-400 transition-colors">{link.label}</a>
                  </li>
                ))}
              </ul>
            </div>
          </div>

          {/* Bottom bar */}
          <div className="border-t border-slate-800 pt-6 flex flex-col md:flex-row items-center justify-between gap-4">
            <p className="text-xs">{data.footer.copyright}</p>
            <div className="flex items-center gap-3">
              <span className="text-xs text-slate-500">Platform & workflow by</span>
              <div className="bg-white rounded px-2.5 py-1 flex items-center gap-1">
                <span className="text-slate-800 font-bold text-sm tracking-tight">OJS</span>
                <span className="text-slate-400 text-xs">/</span>
                <span className="text-slate-800 font-bold text-sm tracking-tight">PKP</span>
              </div>
            </div>
          </div>
        </div>
      </footer>
    </div>
  )
}

export function normalizeHomeData(payload) {
  const currentIssue = payload?.currentIssue || {}
  const articles = Array.isArray(payload?.articles) ? payload.articles : []
  const archives = Array.isArray(payload?.archives) ? payload.archives : []
  const contextDescription = payload?.about?.description || ''

  return {
    siteName: payload?.siteName || 'Journal',
    tabs: payload?.tabs || DEFAULT_TABS,
    submitUrl: payload?.submitUrl || '#',
    guidelinesUrl: payload?.guidelinesUrl || '#',
    userMenuLabel: payload?.userMenuLabel || 'Sign In',
    userMenuItems: payload?.userMenuItems || [],
    hero: {
      title: payload?.hero?.title || payload?.siteName || 'Journal',
      description: payload?.hero?.description || contextDescription || 'Peer-reviewed journal homepage.',
      primaryCtaLabel: payload?.hero?.primaryCtaLabel || 'Submit Manuscript',
      secondaryCtaLabel: payload?.hero?.secondaryCtaLabel || 'Author Guidelines',
      stats: payload?.hero?.stats || [],
    },
    currentIssue: {
      identification: currentIssue.identification || 'Current Issue',
      metaLine: currentIssue.metaLine || `${articles.length} articles`,
      publishedLabel: currentIssue.publishedLabel || '',
    },
    articles,
    archives,
    about: {
      heading: payload?.about?.heading || 'About the Journal',
      description: contextDescription || 'Learn more about the Journal over here.',
      stats: payload?.about?.stats || [],
    },
    teamMembers: payload?.teamMembers || [],
    footer: {
      description: payload?.footer?.description || contextDescription || '',
      issn: payload?.footer?.issn || '',
      navigateLinks: payload?.footer?.navigateLinks || [],
      policyLinks: payload?.footer?.policyLinks || [],
      copyright: payload?.footer?.copyright || '',
    },
  }
}
