import React, { useEffect, useState } from 'react';
import {
    CheckCircle2,
    Download,
    Eye,
    FileText,
    Printer,
    Search,
    ShieldCheck,
    X,
} from 'lucide-react';
import { api, extractErrorMessage, formatDateId } from '../api';
import { FormulirCetakModal } from '../components/FormulirCetakModal';
import { TeleramDetailModal } from '../components/TeleramDetailModal';
import { TimelineViewer } from '../components/TimelineViewer';
import { CalculationRecord } from '../types';

export const HistoryPage: React.FC = () => {
    const [items, setItems] = useState<CalculationRecord[]>([]);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [selected, setSelected] = useState<CalculationRecord | null>(null);
    const [versions, setVersions] = useState<any[]>([]);
    const [teleramOpen, setTeleramOpen] = useState(false);
    const [formulirOpen, setFormulirOpen] = useState(false);
    const [verifyNote, setVerifyNote] = useState('');
    const [verifyStatus, setVerifyStatus] = useState<'terverifikasi' | 'perlu_pemeriksaan' | 'ditolak'>('terverifikasi');

    const load = async () => {
        setLoading(true);
        try {
            const res = await api.get('/calculations', {
                params: { search, status_verifikasi: statusFilter || undefined, per_page: 20 },
            });
            setItems(res.data.data || []);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, [search, statusFilter]);

    const openDetail = async (id: number) => {
        try {
            const res = await api.get(`/calculations/${id}`);
            setSelected(res.data.data);
            setVersions(res.data.versions || []);
            setVerifyNote(res.data.data.catatan_petugas || '');
        } catch (err) {
            alert(extractErrorMessage(err));
        }
    };

    const handleVerify = async () => {
        if (!selected) return;
        try {
            const res = await api.post(`/calculations/${selected.id}/verify`, {
                status_verifikasi: verifyStatus,
                catatan_petugas: verifyNote,
            });
            setSelected(res.data.data);
            load();
        } catch (err) {
            alert(extractErrorMessage(err));
        }
    };

    return (
        <div className="space-y-5">
            <div>
                <h2 className="text-lg sm:text-xl font-bold text-[#0F2942]">Riwayat Perhitungan</h2>
                <p className="text-xs sm:text-sm text-slate-500">
                    Seluruh hasil perhitungan tersimpan permanen dengan versioning dan tidak pernah dihapus
                </p>
            </div>

            <div className="bg-white rounded-xl border border-slate-200 p-3.5 shadow-xs flex flex-col sm:flex-row gap-3">
                <div className="relative flex-1">
                    <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nama WBP atau nomor register..."
                        className="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm"
                    />
                </div>
                <select
                    value={statusFilter}
                    onChange={(e) => setStatusFilter(e.target.value)}
                    className="px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white"
                >
                    <option value="">Semua Status Verifikasi</option>
                    <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                    <option value="perlu_pemeriksaan">Perlu Pemeriksaan</option>
                    <option value="terverifikasi">Terverifikasi</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>

            {/* Table / Cards */}
            <div className="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-left border-collapse min-w-[680px]">
                        <thead>
                            <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                                <th className="py-3 px-4">Warga Binaan</th>
                                <th className="py-3 px-4">Versi</th>
                                <th className="py-3 px-4">Petugas</th>
                                <th className="py-3 px-4">Ekspirasi Akhir</th>
                                <th className="py-3 px-4">Verifikasi</th>
                                <th className="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-sm">
                            {loading ? (
                                <tr><td colSpan={6} className="py-8 text-center text-slate-500">Memuat riwayat...</td></tr>
                            ) : items.length === 0 ? (
                                <tr><td colSpan={6} className="py-8 text-center text-slate-500">Belum ada riwayat perhitungan.</td></tr>
                            ) : (
                                items.map((c) => (
                                    <tr key={c.id} className="hover:bg-slate-50/70">
                                        <td className="py-3 px-4">
                                            <p className="font-semibold text-slate-900">{c.inmate?.nama_lengkap || '-'}</p>
                                            <p className="text-xs font-mono text-slate-500">{c.inmate?.nomor_register}</p>
                                        </td>
                                        <td className="py-3 px-4 font-semibold text-blue-800">v{c.version}</td>
                                        <td className="py-3 px-4 text-slate-700">{c.officer?.name || 'Sistem'}</td>
                                        <td className="py-3 px-4 font-medium">{formatDateId(c.result_snapshot?.ekspirasi?.ekspirasi_akhir)}</td>
                                        <td className="py-3 px-4">
                                            <span className="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                                {c.status_verifikasi.replace(/_/g, ' ')}
                                            </span>
                                        </td>
                                        <td className="py-3 px-4 text-right">
                                            <div className="inline-flex items-center gap-1">
                                                <button type="button" onClick={() => openDetail(c.id)} className="p-1.5 rounded-lg text-blue-700 hover:bg-blue-50 cursor-pointer" title="Detail & Verifikasi"><Eye className="w-4 h-4" /></button>
                                                <a href={`/api/calculations/${c.id}/export/pdf`} className="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100" title="Export PDF"><FileText className="w-4 h-4" /></a>
                                                <a href={`/api/calculations/${c.id}/export/excel`} className="p-1.5 rounded-lg text-emerald-700 hover:bg-emerald-50" title="Export Excel"><Download className="w-4 h-4" /></a>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* Detail & Verifikasi Modal */}
            {selected && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-2 sm:p-4">
                    <div className="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
                        <div className="px-4 sm:px-6 py-4 bg-[#0F2942] text-white flex items-center justify-between">
                            <div>
                                <h3 className="text-base font-bold">
                                    Riwayat Perhitungan v{selected.version} — {selected.inmate?.nama_lengkap}
                                </h3>
                                <p className="text-xs text-blue-200">
                                    Metode: {selected.metode_perhitungan} • Petugas: {selected.officer?.name || '-'}
                                </p>
                            </div>
                            <button type="button" onClick={() => setSelected(null)} className="p-1 rounded hover:bg-white/10 cursor-pointer"><X className="w-5 h-5" /></button>
                        </div>

                        <div className="p-4 sm:p-6 overflow-y-auto space-y-5 text-sm">
                            <div className="flex flex-wrap gap-2">
                                <button type="button" onClick={() => setTeleramOpen(true)} className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-50 text-blue-700 font-semibold text-xs cursor-pointer">
                                    <Search className="w-3.5 h-3.5" /> CEK PERHITUNGAN TELERAM
                                </button>
                                <button type="button" onClick={() => setFormulirOpen(true)} className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-slate-900 text-white font-semibold text-xs cursor-pointer">
                                    <FileText className="w-3.5 h-3.5" /> Preview Formulir (A4)
                                </button>
                                <a href={`/api/calculations/${selected.id}/export/formulir-pdf`} className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-800 text-slate-900 font-semibold text-xs">
                                    <FileText className="w-3.5 h-3.5" /> PDF Formulir Hitam-Putih
                                </a>
                                <a href={`/api/calculations/${selected.id}/export/pdf`} className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 text-slate-700 font-medium text-xs">
                                    <FileText className="w-3.5 h-3.5" /> Export PDF (A4)
                                </a>
                                <a href={`/api/calculations/${selected.id}/export/excel`} className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 text-slate-700 font-medium text-xs">
                                    <Download className="w-3.5 h-3.5" /> Export Excel
                                </a>
                                <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 text-slate-700 font-medium text-xs cursor-pointer">
                                    <Printer className="w-3.5 h-3.5" /> Cetak
                                </button>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div className="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">1/3 Pidana</p>
                                    <p className="font-bold text-[#0F2942]">{formatDateId(selected.result_snapshot.teleram_pecahan.sepertiga.tanggal)}</p>
                                </div>
                                <div className="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">1/2 Pidana</p>
                                    <p className="font-bold text-[#0F2942]">{formatDateId(selected.result_snapshot.teleram_pecahan.seperdua.tanggal)}</p>
                                </div>
                                <div className="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">2/3 Pidana</p>
                                    <p className="font-bold text-[#0F2942]">{formatDateId(selected.result_snapshot.teleram_pecahan.duapertiga.tanggal)}</p>
                                </div>
                                <div className="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">Ekspirasi Akhir</p>
                                    <p className="font-bold text-[#0F2942]">{formatDateId(selected.result_snapshot.ekspirasi.ekspirasi_akhir)}</p>
                                </div>
                            </div>

                            <TimelineViewer nodes={selected.result_snapshot.timeline} />

                            {/* Verifikasi Petugas */}
                            <div className="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3">
                                <div className="flex items-center gap-2 font-semibold text-[#0F2942] text-xs">
                                    <ShieldCheck className="w-4 h-4 text-blue-700" />
                                    Verifikasi Hasil Perhitungan
                                </div>
                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <select
                                        value={verifyStatus}
                                        onChange={(e) => setVerifyStatus(e.target.value as any)}
                                        className="px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white"
                                    >
                                        <option value="terverifikasi">Terverifikasi</option>
                                        <option value="perlu_pemeriksaan">Perlu Pemeriksaan</option>
                                        <option value="ditolak">Ditolak</option>
                                    </select>
                                    <input
                                        type="text"
                                        value={verifyNote}
                                        onChange={(e) => setVerifyNote(e.target.value)}
                                        placeholder="Catatan verifikasi petugas..."
                                        className="sm:col-span-2 px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white"
                                    />
                                </div>
                                <button
                                    type="button"
                                    onClick={handleVerify}
                                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0F2942] text-white text-xs font-medium cursor-pointer"
                                >
                                    <CheckCircle2 className="w-3.5 h-3.5" /> Simpan Status Verifikasi
                                </button>
                            </div>

                            {/* Riwayat Versi */}
                            {versions.length > 1 && (
                                <div className="text-xs">
                                    <p className="font-semibold text-slate-700 mb-1">Riwayat Versi Perhitungan WBP Ini:</p>
                                    <div className="flex flex-wrap gap-2">
                                        {versions.map((v) => (
                                            <button
                                                key={v.id}
                                                type="button"
                                                onClick={() => openDetail(v.id)}
                                                className={`px-2.5 py-1 rounded-lg border cursor-pointer ${
                                                    v.id === selected.id
                                                        ? 'bg-[#0F2942] text-white border-[#0F2942]'
                                                        : 'bg-white text-slate-700 border-slate-300'
                                                }`}
                                            >
                                                v{v.version} ({v.status_verifikasi})
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}

            <TeleramDetailModal open={teleramOpen} onClose={() => setTeleramOpen(false)} result={selected?.result_snapshot || null} />
            <FormulirCetakModal
                open={formulirOpen}
                onClose={() => setFormulirOpen(false)}
                inmate={selected?.inmate || null}
                result={selected?.result_snapshot || null}
                calculationId={selected?.id || null}
            />
        </div>
    );
};

