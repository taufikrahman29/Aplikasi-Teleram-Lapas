import React, { useEffect, useState } from 'react';
import {
    Calculator,
    Download,
    Edit3,
    Eye,
    Plus,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { api, extractErrorMessage, formatDateId } from '../api';
import { Inmate } from '../types';

interface InmatesPageProps {
    onCalculateForInmate: (inmate: Inmate) => void;
    openCreateTrigger?: number;
}

const emptyForm = (): Partial<Inmate> => ({
    nama_lengkap: '',
    bin_binti: '',
    nama_orang_tua: '',
    nomor_register: '',
    tanggal_lahir: '',
    agama: 'Islam',
    kewarganegaraan: 'Indonesia',
    jenis_perkara: 'Pidana Umum',
    jenis_pidana: 'Pidana Penjara',
    nomor_putusan: '',
    tanggal_putusan: '',
    tanggal_bht: '',
    lama_pidana_tahun: 0,
    lama_pidana_bulan: 0,
    lama_pidana_hari: 0,
    lama_pidana_map_hari: 0,
    pidana_denda: 0,
    subsider_denda_tahun: 0,
    subsider_denda_bulan: 0,
    subsider_denda_hari: 0,
    subsider_denda_dibayar: false,
    subsider_up_tahun: 0,
    subsider_up_bulan: 0,
    subsider_up_hari: 0,
    subsider_up_dibayar: false,
    subsider_restitusi_tahun: 0,
    subsider_restitusi_bulan: 0,
    subsider_restitusi_hari: 0,
    subsider_restitusi_dibayar: false,
    tanggal_awal_penahanan: '',
    tanggal_penahanan_akhir: '',
    tanggal_mulai_menjalani_putusan: '',
    tanggal_pertama_ditahan_golongan: '',
    tanggal_eksekusi_ba8: '',
    status_penahanan: 'Narapidana',
    mode_penahanan: 'normal',
    catatan: '',
});

export const InmatesPage: React.FC<InmatesPageProps> = ({ onCalculateForInmate, openCreateTrigger }) => {
    const [items, setItems] = useState<Inmate[]>([]);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [page, setPage] = useState(1);
    const [lastPage, setLastPage] = useState(1);
    const [total, setTotal] = useState(0);

    const [modalOpen, setModalOpen] = useState(false);
    const [detailItem, setDetailItem] = useState<Inmate | null>(null);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [form, setForm] = useState<Partial<Inmate>>(emptyForm());
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const loadInmates = async (p = page) => {
        setLoading(true);
        try {
            const res = await api.get('/inmates', {
                params: { search, status_penahanan: statusFilter || undefined, page: p, per_page: 10 },
            });
            setItems(res.data.data);
            setPage(res.data.current_page);
            setLastPage(res.data.last_page);
            setTotal(res.data.total);
        } catch (err) {
            setError(extractErrorMessage(err));
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        loadInmates(1);
    }, [search, statusFilter]);

    useEffect(() => {
        if (openCreateTrigger && openCreateTrigger > 0) {
            openCreate();
        }
    }, [openCreateTrigger]);

    const openCreate = () => {
        setEditingId(null);
        setForm(emptyForm());
        setError(null);
        setModalOpen(true);
    };

    const openEdit = (inmate: Inmate) => {
        setEditingId(inmate.id);
        setForm({ ...emptyForm(), ...inmate });
        setError(null);
        setModalOpen(true);
    };

    const handleSave = async (e: React.FormEvent) => {
        e.preventDefault();
        setSaving(true);
        setError(null);
        try {
            if (editingId) {
                await api.put(`/inmates/${editingId}`, form);
            } else {
                await api.post('/inmates', form);
            }
            setModalOpen(false);
            loadInmates(page);
        } catch (err) {
            setError(extractErrorMessage(err));
        } finally {
            setSaving(false);
        }
    };

    const handleDelete = async (inmate: Inmate) => {
        if (!window.confirm(`Hapus data Warga Binaan "${inmate.nama_lengkap}" (${inmate.nomor_register})? Penghapusan akan dicatat dalam audit log.`)) {
            return;
        }
        try {
            await api.delete(`/inmates/${inmate.id}`);
            loadInmates(page);
        } catch (err) {
            alert(extractErrorMessage(err));
        }
    };

    const handleShowDetail = async (id: number) => {
        try {
            const res = await api.get(`/inmates/${id}`);
            setDetailItem(res.data.data);
        } catch (err) {
            alert(extractErrorMessage(err));
        }
    };

    return (
        <div className="space-y-5">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 className="text-lg sm:text-xl font-bold text-[#0F2942]">Data Warga Binaan</h2>
                    <p className="text-xs sm:text-sm text-slate-500">Total terdaftar: {total} WBP</p>
                </div>
                <div className="flex flex-col sm:flex-row gap-2">
                    <a
                        href="/api/inmates/export/excel"
                        className="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium"
                    >
                        <Download className="w-4 h-4" />
                        Export Excel
                    </a>
                    <button
                        type="button"
                        onClick={openCreate}
                        className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#0F2942] hover:bg-[#163859] text-white text-sm font-medium cursor-pointer"
                    >
                        <Plus className="w-4 h-4" />
                        Tambah WBP
                    </button>
                </div>
            </div>

            {/* Search & Filter */}
            <div className="bg-white rounded-xl border border-slate-200 p-3.5 shadow-xs flex flex-col sm:flex-row gap-3">
                <div className="relative flex-1">
                    <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nama, nomor register, perkara, atau putusan..."
                        className="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-600"
                    />
                </div>
                <select
                    value={statusFilter}
                    onChange={(e) => setStatusFilter(e.target.value)}
                    className="px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-600"
                >
                    <option value="">Semua Status Penahanan</option>
                    <option value="Narapidana">Narapidana</option>
                    <option value="Tahanan">Tahanan</option>
                    <option value="Bebas">Bebas</option>
                </select>
            </div>

            {/* Desktop Table */}
            <div className="hidden md:block bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead>
                            <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                                <th className="py-3 px-4">No. Register</th>
                                <th className="py-3 px-4">Nama Lengkap</th>
                                <th className="py-3 px-4">Perkara</th>
                                <th className="py-3 px-4">Lama Pidana</th>
                                <th className="py-3 px-4">Awal Penahanan</th>
                                <th className="py-3 px-4">Status</th>
                                <th className="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-sm">
                            {loading ? (
                                <tr><td colSpan={7} className="py-8 text-center text-slate-500">Memuat data...</td></tr>
                            ) : items.length === 0 ? (
                                <tr><td colSpan={7} className="py-8 text-center text-slate-500">Belum ada data Warga Binaan.</td></tr>
                            ) : (
                                items.map((w) => (
                                    <tr key={w.id} className="hover:bg-slate-50/70">
                                        <td className="py-3 px-4 font-mono text-xs text-slate-700">{w.nomor_register}</td>
                                        <td className="py-3 px-4">
                                            <p className="font-semibold text-slate-900">{w.nama_lengkap}</p>
                                            <p className="text-xs text-slate-500">{w.bin_binti || '-'}</p>
                                        </td>
                                        <td className="py-3 px-4 text-slate-700">{w.jenis_perkara}</td>
                                        <td className="py-3 px-4 text-slate-700">
                                            {w.lama_pidana_tahun}T {w.lama_pidana_bulan}B {w.lama_pidana_hari}H
                                        </td>
                                        <td className="py-3 px-4 text-slate-700">{formatDateId(w.tanggal_awal_penahanan)}</td>
                                        <td className="py-3 px-4">
                                            <span className="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                                                {w.status_penahanan}
                                            </span>
                                        </td>
                                        <td className="py-3 px-4 text-right">
                                            <div className="inline-flex items-center gap-1">
                                                <button type="button" onClick={() => onCalculateForInmate(w)} title="Hitung Remisi" className="p-1.5 rounded-lg text-blue-700 hover:bg-blue-50 cursor-pointer"><Calculator className="w-4 h-4" /></button>
                                                <button type="button" onClick={() => handleShowDetail(w.id)} title="Detail" className="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer"><Eye className="w-4 h-4" /></button>
                                                <button type="button" onClick={() => openEdit(w)} title="Edit" className="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 cursor-pointer"><Edit3 className="w-4 h-4" /></button>
                                                <button type="button" onClick={() => handleDelete(w)} title="Hapus" className="p-1.5 rounded-lg text-red-600 hover:bg-red-50 cursor-pointer"><Trash2 className="w-4 h-4" /></button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* Mobile Cards */}
            <div className="md:hidden space-y-3">
                {loading ? (
                    <div className="p-6 text-center text-sm text-slate-500 bg-white rounded-xl border border-slate-200">Memuat data...</div>
                ) : items.length === 0 ? (
                    <div className="p-6 text-center text-sm text-slate-500 bg-white rounded-xl border border-slate-200">Belum ada data Warga Binaan.</div>
                ) : (
                    items.map((w) => (
                        <div key={w.id} className="bg-white rounded-xl border border-slate-200 p-4 shadow-xs space-y-2.5">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <p className="font-bold text-slate-900">{w.nama_lengkap}</p>
                                    <p className="text-xs font-mono text-slate-500">{w.nomor_register}</p>
                                </div>
                                <span className="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 shrink-0">
                                    {w.status_penahanan}
                                </span>
                            </div>
                            <div className="grid grid-cols-2 gap-2 text-xs text-slate-600 pt-1 border-t border-slate-100">
                                <div>Perkara: <strong className="text-slate-800">{w.jenis_perkara}</strong></div>
                                <div>Pidana: <strong className="text-slate-800">{w.lama_pidana_tahun}T {w.lama_pidana_bulan}B {w.lama_pidana_hari}H</strong></div>
                            </div>
                            <div className="grid grid-cols-4 gap-2 pt-2">
                                <button type="button" onClick={() => onCalculateForInmate(w)} className="flex items-center justify-center gap-1 py-2 rounded-lg bg-[#0F2942] text-white text-xs font-medium">
                                    <Calculator className="w-3.5 h-3.5" /> Hitung
                                </button>
                                <button type="button" onClick={() => handleShowDetail(w.id)} className="flex items-center justify-center gap-1 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-medium">
                                    <Eye className="w-3.5 h-3.5" /> Detail
                                </button>
                                <button type="button" onClick={() => openEdit(w)} className="flex items-center justify-center gap-1 py-2 rounded-lg border border-slate-300 text-amber-700 text-xs font-medium">
                                    <Edit3 className="w-3.5 h-3.5" /> Edit
                                </button>
                                <button type="button" onClick={() => handleDelete(w)} className="flex items-center justify-center gap-1 py-2 rounded-lg border border-red-200 text-red-600 text-xs font-medium">
                                    <Trash2 className="w-3.5 h-3.5" /> Hapus
                                </button>
                            </div>
                        </div>
                    ))
                )}
            </div>

            {/* Pagination */}
            {lastPage > 1 && (
                <div className="flex items-center justify-between text-xs sm:text-sm">
                    <span className="text-slate-500">Halaman {page} dari {lastPage}</span>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            disabled={page <= 1}
                            onClick={() => loadInmates(page - 1)}
                            className="px-3 py-1.5 rounded-lg border border-slate-300 bg-white disabled:opacity-50"
                        >
                            Sebelumnya
                        </button>
                        <button
                            type="button"
                            disabled={page >= lastPage}
                            onClick={() => loadInmates(page + 1)}
                            className="px-3 py-1.5 rounded-lg border border-slate-300 bg-white disabled:opacity-50"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            )}

            {/* Create / Edit Modal */}
            {modalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-2 sm:p-4">
                    <div className="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
                        <div className="px-4 sm:px-6 py-4 bg-[#0F2942] text-white flex items-center justify-between">
                            <h3 className="text-base font-bold">{editingId ? 'Edit Data Warga Binaan' : 'Tambah Data Warga Binaan'}</h3>
                            <button type="button" onClick={() => setModalOpen(false)} className="p-1 rounded hover:bg-white/10 cursor-pointer"><X className="w-5 h-5" /></button>
                        </div>

                        <form onSubmit={handleSave} className="p-4 sm:p-6 overflow-y-auto space-y-6">
                            {error && <div className="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">{error}</div>}

                            {/* A. Identitas */}
                            <div>
                                <h4 className="text-xs font-bold uppercase tracking-wider text-blue-800 mb-3">A. Identitas Warga Binaan</h4>
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                                        <input type="text" required value={form.nama_lengkap || ''} onChange={(e) => setForm({ ...form, nama_lengkap: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Bin / Binti</label>
                                        <input type="text" value={form.bin_binti || ''} onChange={(e) => setForm({ ...form, bin_binti: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Nama Orang Tua</label>
                                        <input type="text" value={form.nama_orang_tua || ''} onChange={(e) => setForm({ ...form, nama_orang_tua: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Nomor Register *</label>
                                        <input type="text" required value={form.nomor_register || ''} onChange={(e) => setForm({ ...form, nomor_register: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal Lahir</label>
                                        <input type="date" value={form.tanggal_lahir || ''} onChange={(e) => setForm({ ...form, tanggal_lahir: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Agama</label>
                                        <select value={form.agama || 'Islam'} onChange={(e) => setForm({ ...form, agama: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                                            <option value="Islam">Islam</option>
                                            <option value="Kristen">Kristen</option>
                                            <option value="Katolik">Katolik</option>
                                            <option value="Hindu">Hindu</option>
                                            <option value="Buddha">Buddha</option>
                                            <option value="Konghucu">Konghucu</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Kewarganegaraan</label>
                                        <input type="text" value={form.kewarganegaraan || 'Indonesia'} onChange={(e) => setForm({ ...form, kewarganegaraan: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                </div>
                            </div>

                            {/* B. Data Perkara */}
                            <div>
                                <h4 className="text-xs font-bold uppercase tracking-wider text-blue-800 mb-3">B. Data Perkara &amp; Lama Pidana</h4>
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Jenis Perkara *</label>
                                        <input type="text" required value={form.jenis_perkara || ''} onChange={(e) => setForm({ ...form, jenis_perkara: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Jenis Pidana</label>
                                        <input type="text" value={form.jenis_pidana || ''} onChange={(e) => setForm({ ...form, jenis_pidana: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Nomor Putusan</label>
                                        <input type="text" value={form.nomor_putusan || ''} onChange={(e) => setForm({ ...form, nomor_putusan: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal Putusan</label>
                                        <input type="date" value={form.tanggal_putusan || ''} onChange={(e) => setForm({ ...form, tanggal_putusan: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal BHT</label>
                                        <input type="date" value={form.tanggal_bht || ''} onChange={(e) => setForm({ ...form, tanggal_bht: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Pidana Denda (Rp)</label>
                                        <input type="number" min={0} value={form.pidana_denda ?? 0} onChange={(e) => setForm({ ...form, pidana_denda: Number(e.target.value) })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Lama Pidana Tahun *</label>
                                        <input type="number" min={0} required value={form.lama_pidana_tahun ?? 0} onChange={(e) => setForm({ ...form, lama_pidana_tahun: Number(e.target.value) })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Lama Pidana Bulan *</label>
                                        <input type="number" min={0} max={11} required value={form.lama_pidana_bulan ?? 0} onChange={(e) => setForm({ ...form, lama_pidana_bulan: Number(e.target.value) })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Lama Pidana Hari *</label>
                                        <input type="number" min={0} max={29} required value={form.lama_pidana_hari ?? 0} onChange={(e) => setForm({ ...form, lama_pidana_hari: Number(e.target.value) })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                </div>
                            </div>

                            {/* C. Data Penahanan */}
                            <div>
                                <h4 className="text-xs font-bold uppercase tracking-wider text-blue-800 mb-3">C. Data Penahanan</h4>
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal Awal Penahanan</label>
                                        <input type="date" value={form.tanggal_awal_penahanan || ''} onChange={(e) => setForm({ ...form, tanggal_awal_penahanan: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal Penahanan Akhir</label>
                                        <input type="date" value={form.tanggal_penahanan_akhir || ''} onChange={(e) => setForm({ ...form, tanggal_penahanan_akhir: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Mulai Menjalani Putusan</label>
                                        <input type="date" value={form.tanggal_mulai_menjalani_putusan || ''} onChange={(e) => setForm({ ...form, tanggal_mulai_menjalani_putusan: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Pertama Ditahan Golongan</label>
                                        <input type="date" value={form.tanggal_pertama_ditahan_golongan || ''} onChange={(e) => setForm({ ...form, tanggal_pertama_ditahan_golongan: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal Eksekusi / BA 8</label>
                                        <input type="date" value={form.tanggal_eksekusi_ba8 || ''} onChange={(e) => setForm({ ...form, tanggal_eksekusi_ba8: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 mb-1">Status Penahanan</label>
                                        <select value={form.status_penahanan || 'Narapidana'} onChange={(e) => setForm({ ...form, status_penahanan: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                                            <option value="Narapidana">Narapidana</option>
                                            <option value="Tahanan">Tahanan</option>
                                            <option value="Bebas">Bebas</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div className="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-3 border-t border-slate-200">
                                <button type="button" onClick={() => setModalOpen(false)} className="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" disabled={saving} className="px-5 py-2.5 rounded-lg bg-[#0F2942] text-white text-sm font-medium disabled:opacity-60 cursor-pointer">
                                    {saving ? 'Menyimpan...' : 'Simpan Data WBP'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Detail Modal */}
            {detailItem && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-3 sm:p-4">
                    <div className="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                        <div className="px-5 py-4 bg-[#0F2942] text-white flex items-center justify-between">
                            <div>
                                <h3 className="text-base font-bold">{detailItem.nama_lengkap}</h3>
                                <p className="text-xs text-blue-200">No. Register: {detailItem.nomor_register}</p>
                            </div>
                            <button type="button" onClick={() => setDetailItem(null)} className="p-1 rounded hover:bg-white/10 cursor-pointer"><X className="w-5 h-5" /></button>
                        </div>
                        <div className="p-5 overflow-y-auto space-y-4 text-sm">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">Bin / Binti</p>
                                    <p className="font-semibold">{detailItem.bin_binti || '-'}</p>
                                </div>
                                <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">Jenis Perkara</p>
                                    <p className="font-semibold">{detailItem.jenis_perkara}</p>
                                </div>
                                <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">Lama Pidana</p>
                                    <p className="font-semibold">{detailItem.lama_pidana_tahun} Thn {detailItem.lama_pidana_bulan} Bln {detailItem.lama_pidana_hari} Hr</p>
                                </div>
                                <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">Tanggal Putusan / BHT</p>
                                    <p className="font-semibold">{formatDateId(detailItem.tanggal_putusan)} / {formatDateId(detailItem.tanggal_bht)}</p>
                                </div>
                                <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">Awal Penahanan</p>
                                    <p className="font-semibold">{formatDateId(detailItem.tanggal_awal_penahanan)}</p>
                                </div>
                                <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
                                    <p className="text-xs text-slate-500">Eksekusi / BA 8</p>
                                    <p className="font-semibold">{formatDateId(detailItem.tanggal_eksekusi_ba8)}</p>
                                </div>
                            </div>
                        </div>
                        <div className="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => {
                                    const target = detailItem;
                                    setDetailItem(null);
                                    onCalculateForInmate(target);
                                }}
                                className="px-4 py-2 rounded-lg bg-[#0F2942] text-white text-sm font-medium cursor-pointer"
                            >
                                Hitung Remisi &amp; TELERAM
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
};

