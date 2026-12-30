import React, { useEffect, useState } from 'react';
import {
    Activity,
    Calculator,
    CheckCircle2,
    Clock,
    FileCheck2,
    Plus,
    ShieldAlert,
    Users,
} from 'lucide-react';
import { api, extractErrorMessage, formatDateId } from '../api';

interface DashboardPageProps {
    onNavigate: (tab: string) => void;
    onOpenNewInmate: () => void;
}

interface DashboardData {
    statistik: {
        total_wbp: number;
        total_perhitungan: number;
        usulan_remisi: number;
        usulan_pb: number;
        usulan_cb: number;
        usulan_cmb: number;
        menunggu_verifikasi: number;
    };
    grafik_bulanan: { bulan: string; jumlah: number }[];
    aktivitas_terbaru: {
        id: number;
        inmate_id: number;
        nama_wbp: string;
        nomor_register: string;
        petugas: string;
        version: number;
        status_verifikasi: string;
        ekspirasi_akhir: string | null;
        created_at: string;
    }[];
    wbp_terakhir_diperbarui: {
        id: number;
        nama_lengkap: string;
        nomor_register: string;
        jenis_perkara: string;
        status_penahanan: string;
        updated_at: string;
    }[];
}

export const DashboardPage: React.FC<DashboardPageProps> = ({ onNavigate, onOpenNewInmate }) => {
    const [data, setData] = useState<DashboardData | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        const load = async () => {
            try {
                const res = await api.get('/dashboard');
                setData(res.data);
            } catch (err) {
                setError(extractErrorMessage(err));
            } finally {
                setLoading(false);
            }
        };
        load();
    }, []);

    if (loading) {
        return <div className="p-6 text-sm text-slate-500">Memuat ringkasan dashboard dari database...</div>;
    }

    if (error || !data) {
        return (
            <div className="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                {error || 'Gagal memuat data dashboard.'}
            </div>
        );
    }

    const stats = [
        { label: 'Total Warga Binaan', value: data.statistik.total_wbp, icon: Users, color: 'text-blue-700 bg-blue-50' },
        { label: 'Total Perhitungan', value: data.statistik.total_perhitungan, icon: Calculator, color: 'text-indigo-700 bg-indigo-50' },
        { label: 'Usulan Remisi', value: data.statistik.usulan_remisi, icon: FileCheck2, color: 'text-emerald-700 bg-emerald-50' },
        { label: 'Usulan PB (Syarat Waktu)', value: data.statistik.usulan_pb, icon: CheckCircle2, color: 'text-sky-700 bg-sky-50' },
        { label: 'Usulan CB (Syarat Waktu)', value: data.statistik.usulan_cb, icon: CheckCircle2, color: 'text-cyan-700 bg-cyan-50' },
        { label: 'Usulan CMB (Syarat Waktu)', value: data.statistik.usulan_cmb, icon: Clock, color: 'text-teal-700 bg-teal-50' },
        { label: 'Menunggu Verifikasi', value: data.statistik.menunggu_verifikasi, icon: ShieldAlert, color: 'text-amber-700 bg-amber-50' },
    ];

    const maxChart = Math.max(1, ...data.grafik_bulanan.map((b) => b.jumlah));

    return (
        <div className="space-y-6">
            {/* Action Header */}
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 className="text-lg sm:text-xl font-bold text-[#0F2942]">Dashboard Registrasi</h2>
                    <p className="text-xs sm:text-sm text-slate-500">
                        Ringkasan statistik langsung dari database REMISI CALCULATOR
                    </p>
                </div>
                <div className="flex flex-col sm:flex-row gap-2.5">
                    <button
                        type="button"
                        onClick={onOpenNewInmate}
                        className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium shadow-xs cursor-pointer"
                    >
                        <Plus className="w-4 h-4" />
                        Tambah Data WBP
                    </button>
                    <button
                        type="button"
                        onClick={() => onNavigate('perhitungan')}
                        className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#0F2942] hover:bg-[#163859] text-white text-sm font-medium shadow-xs cursor-pointer"
                    >
                        <Calculator className="w-4 h-4" />
                        Perhitungan Baru
                    </button>
                </div>
            </div>

            {/* 7 Stat Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                {stats.map((s) => {
                    const Icon = s.icon;
                    return (
                        <div
                            key={s.label}
                            className="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex items-center justify-between"
                        >
                            <div>
                                <p className="text-xs font-medium text-slate-500">{s.label}</p>
                                <p className="mt-1 text-2xl font-bold text-slate-900">{s.value}</p>
                            </div>
                            <div className={`w-10 h-10 rounded-lg flex items-center justify-center ${s.color}`}>
                                <Icon className="w-5 h-5" />
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* Grafik Bulanan & Aktivitas Terbaru */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                {/* Grafik Perhitungan Bulanan */}
                <div className="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
                    <div className="flex items-center justify-between mb-4">
                        <div>
                            <h3 className="text-sm font-semibold text-[#0F2942]">Grafik Perhitungan Bulanan</h3>
                            <p className="text-xs text-slate-500">6 bulan terakhir</p>
                        </div>
                        <Activity className="w-4 h-4 text-blue-700" />
                    </div>
                    <div className="h-44 flex items-end gap-2 sm:gap-3 pt-4 border-b border-slate-100">
                        {data.grafik_bulanan.map((item) => {
                            const heightPct = Math.round((item.jumlah / maxChart) * 100);
                            return (
                                <div key={item.bulan} className="flex-1 flex flex-col items-center justify-end h-full">
                                    <span className="text-xs font-semibold text-slate-700 mb-1">{item.jumlah}</span>
                                    <div
                                        className="w-full max-w-[36px] bg-blue-700 rounded-t-md transition-all duration-300"
                                        style={{ height: `${Math.max(item.jumlah > 0 ? 12 : 4, heightPct)}%` }}
                                    />
                                </div>
                            );
                        })}
                    </div>
                    <div className="flex gap-2 sm:gap-3 mt-2">
                        {data.grafik_bulanan.map((item) => (
                            <div key={item.bulan} className="flex-1 text-center text-[11px] text-slate-500 truncate">
                                {item.bulan}
                            </div>
                        ))}
                    </div>
                </div>

                {/* Aktivitas Perhitungan Terbaru */}
                <div className="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
                    <div className="flex items-center justify-between mb-3">
                        <h3 className="text-sm font-semibold text-[#0F2942]">Aktivitas Perhitungan Terbaru</h3>
                        <button
                            type="button"
                            onClick={() => onNavigate('riwayat')}
                            className="text-xs font-medium text-blue-700 hover:underline cursor-pointer"
                        >
                            Lihat Semua
                        </button>
                    </div>
                    {data.aktivitas_terbaru.length === 0 ? (
                        <div className="py-8 text-center text-sm text-slate-500">
                            Belum ada perhitungan tersimpan. Klik <strong>Perhitungan Baru</strong> untuk memulai.
                        </div>
                    ) : (
                        <div className="divide-y divide-slate-100">
                            {data.aktivitas_terbaru.map((act) => (
                                <div key={act.id} className="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                    <div>
                                        <p className="text-sm font-medium text-slate-900">
                                            {act.nama_wbp}{' '}
                                            <span className="text-xs text-slate-500">({act.nomor_register})</span>
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            v{act.version} • Petugas: {act.petugas} • Ekspirasi: {formatDateId(act.ekspirasi_akhir)}
                                        </p>
                                    </div>
                                    <span className="self-start sm:self-center inline-flex px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700">
                                        {act.status_verifikasi.replace(/_/g, ' ')}
                                    </span>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            {/* Daftar Data Terakhir Diperbarui */}
            <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
                <div className="flex items-center justify-between mb-3">
                    <h3 className="text-sm font-semibold text-[#0F2942]">Data Warga Binaan Terakhir Diperbarui</h3>
                    <button
                        type="button"
                        onClick={() => onNavigate('wbp')}
                        className="text-xs font-medium text-blue-700 hover:underline cursor-pointer"
                    >
                        Kelola Data WBP
                    </button>
                </div>
                {data.wbp_terakhir_diperbarui.length === 0 ? (
                    <div className="py-6 text-center text-sm text-slate-500">
                        Belum ada data Warga Binaan di database.
                    </div>
                ) : (
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        {data.wbp_terakhir_diperbarui.map((w) => (
                            <div key={w.id} className="p-3.5 rounded-lg border border-slate-200 bg-slate-50/50">
                                <p className="text-sm font-semibold text-slate-900 truncate">{w.nama_lengkap}</p>
                                <p className="text-xs text-slate-500">Reg: {w.nomor_register}</p>
                                <div className="mt-2 flex items-center justify-between text-xs">
                                    <span className="text-slate-600">{w.jenis_perkara}</span>
                                    <span className="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-medium">
                                        {w.status_penahanan}
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
};

