import React, { useEffect, useState } from 'react';
import {
    Calculator,
    Calendar,
    History,
    LayoutDashboard,
    LogOut,
    Menu,
    Settings,
    ShieldAlert,
    UserCheck,
    Users,
    X,
} from 'lucide-react';
import { api } from './api';
import { CalculatorPage } from './pages/CalculatorPage';
import { DashboardPage } from './pages/DashboardPage';
import { HistoryPage } from './pages/HistoryPage';
import { InmatesPage } from './pages/InmatesPage';
import { LoginPage } from './pages/LoginPage';
import { SettingsPage } from './pages/SettingsPage';
import { TimelinePage } from './pages/TimelinePage';
import { CalculationResult, Inmate, User } from './types';

type TabKey = 'dashboard' | 'wbp' | 'perhitungan' | 'timeline' | 'riwayat' | 'pengaturan';

export const MainApp: React.FC = () => {
    const [user, setUser] = useState<User | null>(null);
    const [checkingAuth, setCheckingAuth] = useState(true);
    const [activeTab, setActiveTab] = useState<TabKey>('dashboard');
    const [moreMenuOpen, setMoreMenuOpen] = useState(false);

    const [selectedInmate, setSelectedInmate] = useState<Inmate | null>(null);
    const [latestResult, setLatestResult] = useState<CalculationResult | null>(null);
    const [createInmateTrigger, setCreateInmateTrigger] = useState(0);

    useEffect(() => {
        api.get('/auth/me')
            .then((res) => setUser(res.data.user))
            .catch(() => setUser(null))
            .finally(() => setCheckingAuth(false));
    }, []);

    const handleLogout = async () => {
        try {
            await api.post('/auth/logout');
        } catch {
            // ignore
        }
        setUser(null);
        setMoreMenuOpen(false);
    };

    if (checkingAuth) {
        return (
            <div className="min-h-screen flex items-center justify-center bg-slate-50 text-sm text-slate-500">
                Memuat REMISI CALCULATOR...
            </div>
        );
    }

    if (!user) {
        return <LoginPage onSuccess={(u) => setUser(u)} />;
    }

    const navItems: { key: TabKey; label: string; icon: React.ComponentType<{ className?: string }> }[] = [
        { key: 'dashboard', label: 'Dashboard', icon: LayoutDashboard },
        { key: 'wbp', label: 'Data Warga Binaan', icon: Users },
        { key: 'perhitungan', label: 'Perhitungan Remisi', icon: Calculator },
        { key: 'timeline', label: 'Timeline Masa Pidana', icon: Calendar },
        { key: 'riwayat', label: 'Riwayat Perhitungan', icon: History },
        { key: 'pengaturan', label: 'Pengaturan', icon: Settings },
    ];

    const navigate = (tab: string) => {
        setActiveTab(tab as TabKey);
        setMoreMenuOpen(false);
    };

    return (
        <div className="min-h-screen flex bg-slate-50 text-slate-900">
            {/* Desktop Sidebar (>= 1024px) */}
            <aside className="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 bg-[#0F2942] text-white no-print">
                <div className="px-5 py-5 border-b border-white/10 flex items-center gap-3">
                    <img
                        src="/images/logo-kemenimipas.png"
                        alt="Logo Kemenimipas"
                        className="w-10 h-10 object-contain shrink-0"
                    />
                    <div className="min-w-0">
                        <h1 className="text-sm font-bold tracking-wide truncate">REMISI CALCULATOR</h1>
                        <p className="text-[11px] text-blue-200 truncate">Usulan PB / CB / Remisi</p>
                    </div>
                </div>

                <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                    {navItems.map((item) => {
                        const Icon = item.icon;
                        const active = activeTab === item.key;
                        return (
                            <button
                                key={item.key}
                                type="button"
                                onClick={() => navigate(item.key)}
                                className={`w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors cursor-pointer ${
                                    active
                                        ? 'bg-blue-700 text-white shadow-xs'
                                        : 'text-slate-200 hover:bg-white/10'
                                }`}
                            >
                                <Icon className="w-4 h-4 shrink-0" />
                                <span className="truncate">{item.label}</span>
                            </button>
                        );
                    })}
                </nav>

                <div className="p-4 border-t border-white/10 space-y-3">
                    <div className="flex items-center gap-2.5">
                        <div className="w-8 h-8 rounded-full bg-blue-700 flex items-center justify-center text-xs font-bold shrink-0">
                            {user.name.charAt(0).toUpperCase()}
                        </div>
                        <div className="min-w-0">
                            <p className="text-xs font-semibold truncate">{user.name}</p>
                            <p className="text-[11px] text-blue-200 truncate">{user.jabatan}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleLogout}
                        className="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-white/10 hover:bg-white/15 text-xs font-medium text-white cursor-pointer"
                    >
                        <LogOut className="w-3.5 h-3.5" />
                        Keluar
                    </button>
                </div>
            </aside>

            {/* Main Content Wrapper */}
            <div className="flex-1 lg:pl-64 flex flex-col min-w-0 pb-20 lg:pb-6">
                <header className="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 sm:px-6 py-3 flex items-center justify-between no-print">
                    <div className="flex items-center gap-2.5 min-w-0">
                        <img
                            src="/images/logo-kemenimipas.png"
                            alt="Logo Kemenimipas"
                            className="lg:hidden w-8 h-8 object-contain shrink-0"
                        />
                        <div className="min-w-0">
                            <p className="text-sm sm:text-base font-bold text-[#0F2942] truncate">
                                REMISI CALCULATOR
                            </p>
                            <p className="text-[11px] text-slate-500 hidden sm:block">
                                Sistem Perhitungan Usulan PB / CB / Remisi — Mesin TELERAM &amp; SDP
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 sm:gap-3">
                        <button
                            type="button"
                            onClick={() => navigate('pengaturan')}
                            className="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-medium text-slate-700 cursor-pointer"
                        >
                            <UserCheck className="w-3.5 h-3.5 text-blue-700" />
                            <span>{user.name}</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => setMoreMenuOpen(true)}
                            className="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-700"
                            aria-label="Menu lainnya"
                        >
                            <Menu className="w-5 h-5" />
                        </button>
                    </div>
                </header>

                {user.must_change_password && (
                    <div className="mx-4 sm:mx-6 mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-300 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs sm:text-sm text-amber-900 no-print">
                        <div className="flex items-center gap-2">
                            <ShieldAlert className="w-4 h-4 shrink-0" />
                            <span>
                                Keamanan Akun: Anda masih menggunakan password awal. Segera ganti password Anda pada login pertama.
                            </span>
                        </div>
                        <button
                            type="button"
                            onClick={() => navigate('pengaturan')}
                            className="self-start sm:self-center px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-semibold cursor-pointer"
                        >
                            Ubah Password Sekarang
                        </button>
                    </div>
                )}

                <main className="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
                    {activeTab === 'dashboard' && (
                        <DashboardPage
                            onNavigate={navigate}
                            onOpenNewInmate={() => {
                                setActiveTab('wbp');
                                setCreateInmateTrigger((n) => n + 1);
                            }}
                        />
                    )}
                    {activeTab === 'wbp' && (
                        <InmatesPage
                            openCreateTrigger={createInmateTrigger}
                            onCalculateForInmate={(inmate) => {
                                setSelectedInmate(inmate);
                                setActiveTab('perhitungan');
                            }}
                        />
                    )}
                    {activeTab === 'perhitungan' && (
                        <CalculatorPage
                            selectedInmate={selectedInmate}
                            onResultReady={(res) => setLatestResult(res)}
                        />
                    )}
                    {activeTab === 'timeline' && <TimelinePage latestResult={latestResult} />}
                    {activeTab === 'riwayat' && <HistoryPage />}
                    {activeTab === 'pengaturan' && (
                        <SettingsPage user={user} onUserUpdated={(u) => setUser(u)} />
                    )}
                </main>
            </div>

            {/* Mobile Bottom Navigation (< 1024px) */}
            <nav className="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 grid grid-cols-5 h-16 no-print">
                {[
                    { key: 'dashboard', label: 'Dashboard', icon: LayoutDashboard },
                    { key: 'wbp', label: 'Data WBP', icon: Users },
                    { key: 'perhitungan', label: 'Hitung', icon: Calculator },
                    { key: 'riwayat', label: 'Riwayat', icon: History },
                ].map((item) => {
                    const Icon = item.icon;
                    const active = activeTab === item.key;
                    return (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => navigate(item.key)}
                            className={`flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium ${
                                active ? 'text-[#0F2942] font-bold' : 'text-slate-500'
                            }`}
                        >
                            <Icon className={`w-5 h-5 ${active ? 'text-blue-700' : 'text-slate-400'}`} />
                            <span className="truncate max-w-full px-1">{item.label}</span>
                        </button>
                    );
                })}
                <button
                    type="button"
                    onClick={() => setMoreMenuOpen(true)}
                    className={`flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium ${
                        activeTab === 'timeline' || activeTab === 'pengaturan' ? 'text-[#0F2942] font-bold' : 'text-slate-500'
                    }`}
                >
                    <Menu className="w-5 h-5 text-slate-500" />
                    <span>Lainnya</span>
                </button>
            </nav>

            {moreMenuOpen && (
                <div className="lg:hidden fixed inset-0 z-50 bg-slate-900/50 flex items-end">
                    <div className="w-full bg-white rounded-t-2xl p-5 space-y-3">
                        <div className="flex items-center justify-between pb-2 border-b border-slate-100">
                            <div>
                                <p className="font-bold text-[#0F2942] text-sm">{user.name}</p>
                                <p className="text-xs text-slate-500">{user.jabatan}</p>
                            </div>
                            <button type="button" onClick={() => setMoreMenuOpen(false)} className="p-1.5 rounded-lg text-slate-500">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <button type="button" onClick={() => navigate('timeline')} className="w-full flex items-center gap-3 p-3 rounded-xl hover:bg-slate-50 text-sm font-medium text-slate-800">
                            <Calendar className="w-5 h-5 text-blue-700" /> Timeline Masa Pidana
                        </button>
                        <button type="button" onClick={() => navigate('pengaturan')} className="w-full flex items-center gap-3 p-3 rounded-xl hover:bg-slate-50 text-sm font-medium text-slate-800">
                            <Settings className="w-5 h-5 text-blue-700" /> Pengaturan &amp; Profil Petugas
                        </button>
                        <button type="button" onClick={handleLogout} className="w-full flex items-center gap-3 p-3 rounded-xl bg-red-50 text-sm font-semibold text-red-700">
                            <LogOut className="w-5 h-5" /> Logout
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
};
