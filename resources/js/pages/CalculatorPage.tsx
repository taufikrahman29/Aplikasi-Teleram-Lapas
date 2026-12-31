import React, { useEffect, useRef, useState } from 'react';
import {
    AlertTriangle,
    Calculator,
    CheckCircle2,
    Download,
    FileText,
    Plus,
    Printer,
    RefreshCw,
    Save,
    Search,
    Trash2,
} from 'lucide-react';
import { api, extractErrorMessage, formatDateId } from '../api';
import { FormulirCetakModal } from '../components/FormulirCetakModal';
import { TeleramDetailModal } from '../components/TeleramDetailModal';
import { TimelineViewer } from '../components/TimelineViewer';
import { CalculationResult, DetentionPeriod, Inmate, RemissionItem } from '../types';

interface CalculatorPageProps {
    selectedInmate: Inmate | null;
    onResultReady?: (result: CalculationResult) => void;
}

export const CalculatorPage: React.FC<CalculatorPageProps> = ({ selectedInmate, onResultReady }) => {
    const [inmates, setInmates] = useState<Inmate[]>([]);
    const [inmateId, setInmateId] = useState<number | ''>(selectedInmate?.id ?? '');

    const [manualNama, setManualNama] = useState(selectedInmate?.nama_lengkap ?? '');
    const [manualNoReg, setManualNoReg] = useState(selectedInmate?.nomor_register ?? '');
    const [manualPerkara, setManualPerkara] = useState(selectedInmate?.jenis_perkara ?? '');
    const [manualNoPidana, setManualNoPidana] = useState(selectedInmate?.nomor_putusan ?? '');

    const [tahun, setTahun] = useState<number>(selectedInmate?.lama_pidana_tahun ?? 0);
    const [bulan, setBulan] = useState<number>(selectedInmate?.lama_pidana_bulan ?? 0);
    const [hari, setHari] = useState<number>(selectedInmate?.lama_pidana_hari ?? 0);
    const [mapHari, setMapHari] = useState<number>(selectedInmate?.lama_pidana_map_hari ?? 0);

    const [modePenahanan, setModePenahanan] = useState<'normal' | 'terputus_1' | 'terputus_2'>(
        selectedInmate?.mode_penahanan ?? 'normal'
    );
    const [metodePerhitungan, setMetodePerhitungan] = useState<'TELERAM_360' | 'KALENDER_FORMULIR'>('TELERAM_360');
    const [metodePotah, setMetodePotah] = useState<'otomatis' | 'manual'>('otomatis');
    const [jenisDefault, setJenisDefault] = useState<'rutan' | 'rumah' | 'kota'>('rutan');

    const [tglAwal, setTglAwal] = useState(selectedInmate?.tanggal_awal_penahanan ?? '');
    const [tglAkhir, setTglAkhir] = useState(selectedInmate?.tanggal_penahanan_akhir ?? '');
    const [tglMenjalani, setTglMenjalani] = useState(selectedInmate?.tanggal_mulai_menjalani_putusan ?? '');
    const [tglPutusan, setTglPutusan] = useState(selectedInmate?.tanggal_putusan ?? '');
    const [tglBht, setTglBht] = useState(selectedInmate?.tanggal_bht ?? '');

    const [detentionPeriods, setDetentionPeriods] = useState<DetentionPeriod[]>([]);
    const [remissions, setRemissions] = useState<RemissionItem[]>([]);

    const [subsDenda, setSubsDenda] = useState({ tahun: 0, bulan: 0, hari: 0, sudah_dibayar: false });
    const [subsUp, setSubsUp] = useState({ tahun: 0, bulan: 0, hari: 0, sudah_dibayar: false });
    const [subsRest, setSubsRest] = useState({ tahun: 0, bulan: 0, hari: 0, sudah_dibayar: false });

    const [syarat, setSyarat] = useState({
        kelakuan_baik: false,
        mengikuti_program_pembinaan: false,
        penurunan_risiko: false,
        dokumen_administratif_lengkap: false,
        verifikasi_petugas: false,
    });

    const [result, setResult] = useState<CalculationResult | null>(null);
    const [savedCalcId, setSavedCalcId] = useState<number | null>(null);
    const [loading, setLoading] = useState(false);
    const [saving, setSaving] = useState(false);
    const [updatingInmate, setUpdatingInmate] = useState(false);
    const [successMsg, setSuccessMsg] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [teleramModalOpen, setTeleramModalOpen] = useState(false);
    const [formulirModalOpen, setFormulirModalOpen] = useState(false);
    const debounceRef = useRef<number | null>(null);

    useEffect(() => {
        api.get('/inmates', { params: { per_page: 50 } }).then((res) => {
            setInmates(res.data.data || []);
        });
    }, []);

    useEffect(() => {
        if (selectedInmate) {
            applyInmate(selectedInmate);
        }
    }, [selectedInmate]);

    const applyInmate = async (inmate: Inmate) => {
        setInmateId(inmate.id);
        setManualNama(`${inmate.nama_lengkap}${inmate.bin_binti ? ' ' + inmate.bin_binti : ''}`);
        setManualNoReg(inmate.nomor_register || '');
        setManualPerkara(inmate.jenis_perkara || '');
        setManualNoPidana(inmate.nomor_putusan || '');
        setTahun(inmate.lama_pidana_tahun);
        setBulan(inmate.lama_pidana_bulan);
        setHari(inmate.lama_pidana_hari);
        setMapHari(inmate.lama_pidana_map_hari || 0);
        setModePenahanan(inmate.mode_penahanan || 'normal');
        setTglAwal(inmate.tanggal_awal_penahanan || '');
        setTglAkhir(inmate.tanggal_penahanan_akhir || '');
        setTglMenjalani(inmate.tanggal_mulai_menjalani_putusan || '');
        setTglPutusan(inmate.tanggal_putusan || '');
        setTglBht(inmate.tanggal_bht || '');
        setSubsDenda({
            tahun: inmate.subsider_denda_tahun || 0,
            bulan: inmate.subsider_denda_bulan || 0,
            hari: inmate.subsider_denda_hari || 0,
            sudah_dibayar: !!inmate.subsider_denda_dibayar,
        });
        setSubsUp({
            tahun: inmate.subsider_up_tahun || 0,
            bulan: inmate.subsider_up_bulan || 0,
            hari: inmate.subsider_up_hari || 0,
            sudah_dibayar: !!inmate.subsider_up_dibayar,
        });
        setSubsRest({
            tahun: inmate.subsider_restitusi_tahun || 0,
            bulan: inmate.subsider_restitusi_bulan || 0,
            hari: inmate.subsider_restitusi_hari || 0,
            sudah_dibayar: !!inmate.subsider_restitusi_dibayar,
        });

        try {
            const detail = await api.get(`/inmates/${inmate.id}`);
            const d: Inmate = detail.data.data;
            setDetentionPeriods(d.detention_periods || []);
            setRemissions(
                (d.remissions || []).map((r) => ({
                    ...r,
                    nomor_sk: r.nomor_sk || '',
                    tanggal_sk: r.tanggal_sk || '',
                }))
            );
        } catch {
            // ignore
        }
    };

    const handleSelectInmateId = (idStr: string) => {
        if (!idStr) {
            setInmateId('');
            return;
        }
        const found = inmates.find((i) => i.id === Number(idStr));
        if (found) applyInmate(found);
    };

    const addRemissionRow = () => {
        setRemissions([
            ...remissions,
            {
                jenis_remisi: 'Remisi Umum',
                tahun: 0,
                bulan: 1,
                hari: 0,
                nomor_sk: '',
                tanggal_sk: '',
                status: 'disahkan',
            },
        ]);
    };

    const addDetentionRow = () => {
        setDetentionPeriods([
            ...detentionPeriods,
            { jenis_penahanan: 'rutan', tanggal_mulai: tglAwal || '', tanggal_selesai: tglPutusan || '', keterangan: '' },
        ]);
    };

    const buildPayload = () => ({
        inmate_id: inmateId || undefined,
        lama_pidana_tahun: Number(tahun),
        lama_pidana_bulan: Number(bulan),
        lama_pidana_hari: Number(hari),
        lama_pidana_map_hari: Number(mapHari),
        mode_penahanan: modePenahanan,
        metode_perhitungan: metodePerhitungan,
        metode_potah: metodePotah,
        jenis_penahanan_default: jenisDefault,
        tanggal_awal_penahanan: tglAwal || null,
        tanggal_penahanan_akhir: tglAkhir || null,
        tanggal_mulai_menjalani_putusan: tglMenjalani || null,
        tanggal_putusan: tglPutusan || null,
        tanggal_bht: tglBht || null,
        riwayat_penahanan: detentionPeriods.map((p) => ({
            jenis: p.jenis_penahanan,
            tanggal_mulai: p.tanggal_mulai,
            tanggal_selesai: p.tanggal_selesai,
            keterangan: p.keterangan,
        })),
        remisi: remissions.map((r) => ({
            jenis_remisi: r.jenis_remisi,
            tahun: Number(r.tahun),
            bulan: Number(r.bulan),
            hari: Number(r.hari),
            nomor_sk: r.nomor_sk,
            tanggal_sk: r.tanggal_sk || null,
            status: r.status,
        })),
        subsider_denda: subsDenda,
        subsider_uang_pengganti: subsUp,
        subsider_restitusi: subsRest,
        syarat_substantif: syarat,
    });

    const handleCalculate = async (silent = false) => {
        const hasSentence = Number(tahun) > 0 || Number(bulan) > 0 || Number(hari) > 0;
        const hasRefDate =
            (modePenahanan === 'normal' && !!tglAwal) ||
            (modePenahanan === 'terputus_1' && !!tglAkhir) ||
            (modePenahanan === 'terputus_2' && !!(tglMenjalani || tglAkhir));

        if (!hasSentence || !hasRefDate) {
            if (!silent) {
                setError('Lengkapi lama pidana dan tanggal acuan penahanan terlebih dahulu.');
            }
            return;
        }

        setLoading(true);
        if (!silent) {
            setError(null);
            setSuccessMsg(null);
        }
        setSavedCalcId(null);
        try {
            const res = await api.post('/calculations/preview', buildPayload());
            setResult(res.data.data);
            onResultReady?.(res.data.data);
            if (!silent) {
                setSuccessMsg('Perhitungan otomatis berhasil diperbarui dari mesin backend.');
            }
        } catch (err) {
            if (!silent) {
                setError(extractErrorMessage(err));
            }
        } finally {
            setLoading(false);
        }
    };

    // Evaluasi otomatis syarat substantif & administratif dari kelengkapan data (tidak bisa diklik manual)
    useEffect(() => {
        const hasSentence = Number(tahun) > 0 || Number(bulan) > 0 || Number(hari) > 0;
        const hasRefDate =
            (modePenahanan === 'normal' && !!tglAwal) ||
            (modePenahanan === 'terputus_1' && !!tglAkhir) ||
            (modePenahanan === 'terputus_2' && !!(tglMenjalani || tglAkhir));
        const isComplete = hasSentence && hasRefDate && !!tglPutusan;

        setSyarat({
            kelakuan_baik: isComplete,
            mengikuti_program_pembinaan: isComplete,
            penurunan_risiko: isComplete,
            dokumen_administratif_lengkap: isComplete,
            verifikasi_petugas: isComplete,
        });
    }, [inmateId, tahun, bulan, hari, modePenahanan, tglAwal, tglAkhir, tglMenjalani, tglPutusan]);

    // Hitung otomatis saat data narapidana, tanggal, atau remisi berubah
    useEffect(() => {
        if (debounceRef.current) {
            window.clearTimeout(debounceRef.current);
        }
        debounceRef.current = window.setTimeout(() => {
            handleCalculate(true);
        }, 400);
        return () => {
            if (debounceRef.current) window.clearTimeout(debounceRef.current);
        };
    }, [
        inmateId,
        tahun,
        bulan,
        hari,
        mapHari,
        modePenahanan,
        metodePerhitungan,
        metodePotah,
        tglAwal,
        tglAkhir,
        tglMenjalani,
        tglPutusan,
        tglBht,
        remissions,
        detentionPeriods,
        syarat,
    ]);

    const handleUpdateInmate = async () => {
        if (!inmateId) {
            setError('Pilih Warga Binaan dari database terlebih dahulu untuk memperbarui data.');
            return;
        }
        setUpdatingInmate(true);
        setError(null);
        setSuccessMsg(null);
        try {
            await api.put(`/inmates/${inmateId}`, {
                nama_lengkap: manualNama || 'Warga Binaan',
                nomor_register: manualNoReg,
                jenis_perkara: manualPerkara || 'Pidana Umum',
                nomor_putusan: manualNoPidana || null,
                lama_pidana_tahun: Number(tahun),
                lama_pidana_bulan: Number(bulan),
                lama_pidana_hari: Number(hari),
                lama_pidana_map_hari: Number(mapHari),
                mode_penahanan: modePenahanan,
                tanggal_awal_penahanan: tglAwal || null,
                tanggal_penahanan_akhir: tglAkhir || null,
                tanggal_mulai_menjalani_putusan: tglMenjalani || null,
                tanggal_putusan: tglPutusan || null,
                tanggal_bht: tglBht || null,
            });
            setSuccessMsg('Data Warga Binaan berhasil diperbarui ke database.');
        } catch (err) {
            setError(extractErrorMessage(err));
        } finally {
            setUpdatingInmate(false);
        }
    };

    const handleSaveHistory = async () => {
        if (!inmateId) {
            setError('Pilih Warga Binaan terlebih dahulu untuk menyimpan ke riwayat.');
            return;
        }
        setSaving(true);
        setError(null);
        try {
            const res = await api.post('/calculations', buildPayload());
            setSavedCalcId(res.data.data.id);
            setResult(res.data.data.result_snapshot);
            onResultReady?.(res.data.data.result_snapshot);
        } catch (err) {
            setError(extractErrorMessage(err));
        } finally {
            setSaving(false);
        }
    };

    return (
        <div className="space-y-6">
            <div>
                <h2 className="text-lg sm:text-xl font-bold text-[#0F2942]">Perhitungan Remisi &amp; TELERAM</h2>
                <p className="text-xs sm:text-sm text-slate-500">
                    Seluruh perhitungan diproses oleh mesin backend TELERAM &amp; Kalkulator Ekspirasi SDP
                </p>
            </div>

            {error && (
                <div className="p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">{error}</div>
            )}

            {successMsg && (
                <div className="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center gap-2 text-sm text-emerald-800">
                    <CheckCircle2 className="w-4 h-4 shrink-0" />
                    <span>{successMsg}</span>
                </div>
            )}

            {/* Form Input */}
            <div className="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 shadow-xs space-y-5">
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div className="md:col-span-2 lg:col-span-1">
                        <label className="block text-xs font-semibold text-slate-700 mb-1">Pilih Warga Binaan (Database)</label>
                        <select
                            value={inmateId}
                            onChange={(e) => handleSelectInmateId(e.target.value)}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white"
                        >
                            <option value="">-- Hitung Manual / Pilih WBP --</option>
                            {inmates.map((w) => (
                                <option key={w.id} value={w.id}>
                                    {w.nama_lengkap} ({w.nomor_register})
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-slate-700 mb-1">Mode Penahanan</label>
                        <select
                            value={modePenahanan}
                            onChange={(e) => setModePenahanan(e.target.value as any)}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white"
                        >
                            <option value="normal">Penahanan Normal / Tidak Terputus</option>
                            <option value="terputus_1">Penahanan Terputus 1 (Acuan Penahanan Akhir)</option>
                            <option value="terputus_2">Penahanan Terputus 2 (Acuan Mulai Menjalani)</option>
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-slate-700 mb-1">Metode Perhitungan</label>
                        <select
                            value={metodePerhitungan}
                            onChange={(e) => setMetodePerhitungan(e.target.value as any)}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white"
                        >
                            <option value="TELERAM_360">TELERAM 360/30 (Konversi Hari)</option>
                            <option value="KALENDER_FORMULIR">Kalender Tahun/Bulan Langsung (Formulir PB/CB)</option>
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-slate-700 mb-1">Metode Potong Tahanan (POTAH)</label>
                        <select
                            value={metodePotah}
                            onChange={(e) => setMetodePotah(e.target.value as any)}
                            className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white"
                        >
                            <option value="otomatis">Otomatis (Awal Penahanan s/d Putusan)</option>
                            <option value="manual">Manual (Rincian Riwayat Penahanan)</option>
                        </select>
                    </div>
                </div>

                {/* Identitas Narapidana (Otomatis atau Manual untuk Formulir A4) */}
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5 pt-2 border-t border-slate-100">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Nama Narapidana</label>
                        <input type="text" value={manualNama} onChange={(e) => setManualNama(e.target.value)} placeholder="Nama lengkap..." className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">No. Register</label>
                        <input type="text" value={manualNoReg} onChange={(e) => setManualNoReg(e.target.value)} placeholder="Contoh: BI / Bks / ..." className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Perkara</label>
                        <input type="text" value={manualPerkara} onChange={(e) => setManualPerkara(e.target.value)} placeholder="Pasal / Perkara..." className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">No. Pidana / Putusan</label>
                        <input type="text" value={manualNoPidana} onChange={(e) => setManualNoPidana(e.target.value)} placeholder="Nomor putusan..." className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                </div>

                {/* Lama Pidana & Tanggal */}
                <div className="grid grid-cols-1 md:grid-cols-4 gap-3.5 pt-2 border-t border-slate-100">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Pidana Tahun</label>
                        <input type="number" min={0} value={tahun} onChange={(e) => setTahun(Number(e.target.value))} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Pidana Bulan</label>
                        <input type="number" min={0} max={11} value={bulan} onChange={(e) => setBulan(Number(e.target.value))} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Pidana Hari</label>
                        <input type="number" min={0} max={29} value={hari} onChange={(e) => setHari(Number(e.target.value))} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Tambahan MAP (Hari)</label>
                        <input type="number" min={0} value={mapHari} onChange={(e) => setMapHari(Number(e.target.value))} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-3.5">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Awal Penahanan</label>
                        <input type="date" value={tglAwal} onChange={(e) => setTglAwal(e.target.value)} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Penahanan Akhir</label>
                        <input type="date" value={tglAkhir} onChange={(e) => setTglAkhir(e.target.value)} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Mulai Menjalani Putusan</label>
                        <input type="date" value={tglMenjalani} onChange={(e) => setTglMenjalani(e.target.value)} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal Putusan</label>
                        <input type="date" value={tglPutusan} onChange={(e) => setTglPutusan(e.target.value)} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-medium text-slate-700 mb-1">Tanggal BHT (Otomatis)</label>
                        <div className={`w-full px-3 py-2 border rounded-lg text-sm flex items-center justify-between gap-2 ${
                            (result?.bht?.tanggal_bht || tglBht)
                                ? 'border-emerald-300 bg-emerald-50/60 text-emerald-900'
                                : 'border-amber-300 bg-amber-50/60 text-amber-900'
                        }`}>
                            <span className="font-medium truncate">
                                {(result?.bht?.tanggal_bht || tglBht)
                                    ? formatDateId(result?.bht?.tanggal_bht || tglBht)
                                    : 'Menunggu Verifikasi BHT'}
                            </span>
                            <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0 ${
                                (result?.bht?.tanggal_bht || tglBht)
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-amber-100 text-amber-800'
                            }`}>
                                {(result?.bht?.tanggal_bht || tglBht) ? 'Terverifikasi' : 'Belum Ada'}
                            </span>
                        </div>
                    </div>
                </div>

                {/* POTAH Manual Periods */}
                {metodePotah === 'manual' && (
                    <div className="pt-3 border-t border-slate-100 space-y-2.5">
                        <div className="flex items-center justify-between">
                            <h4 className="text-xs font-bold uppercase text-slate-600">Rincian Riwayat Penahanan (POTAH Manual)</h4>
                            <button type="button" onClick={addDetentionRow} className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-medium cursor-pointer">
                                <Plus className="w-3.5 h-3.5" /> Tambah Periode
                            </button>
                        </div>
                        {detentionPeriods.map((p, idx) => (
                            <div key={idx} className="grid grid-cols-1 md:grid-cols-4 gap-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
                                <select
                                    value={p.jenis_penahanan}
                                    onChange={(e) => {
                                        const next = [...detentionPeriods];
                                        next[idx].jenis_penahanan = e.target.value as any;
                                        setDetentionPeriods(next);
                                    }}
                                    className="px-2.5 py-2 border border-slate-300 rounded-lg text-xs bg-white"
                                >
                                    <option value="rutan">Penahanan Rutan (1/1)</option>
                                    <option value="rumah">Penahanan Rumah (1/3)</option>
                                    <option value="kota">Tahanan Kota (1/5)</option>
                                    <option value="perpanjangan">Perpanjangan (1/1)</option>
                                    <option value="pembantaran">Pembantaran (Jeda)</option>
                                    <option value="penangguhan">Penangguhan (Jeda)</option>
                                    <option value="lainnya">Lainnya (1/1)</option>
                                </select>
                                <input type="date" value={p.tanggal_mulai} onChange={(e) => { const next = [...detentionPeriods]; next[idx].tanggal_mulai = e.target.value; setDetentionPeriods(next); }} className="px-2.5 py-2 border border-slate-300 rounded-lg text-xs" />
                                <input type="date" value={p.tanggal_selesai} onChange={(e) => { const next = [...detentionPeriods]; next[idx].tanggal_selesai = e.target.value; setDetentionPeriods(next); }} className="px-2.5 py-2 border border-slate-300 rounded-lg text-xs" />
                                <button type="button" onClick={() => setDetentionPeriods(detentionPeriods.filter((_, i) => i !== idx))} className="px-2.5 py-2 rounded-lg text-red-600 hover:bg-red-50 text-xs font-medium flex items-center justify-center gap-1">
                                    <Trash2 className="w-3.5 h-3.5" /> Hapus
                                </button>
                            </div>
                        ))}
                    </div>
                )}

                {/* Tabel Dinamis Remisi */}
                <div className="pt-3 border-t border-slate-100 space-y-3">
                    <div className="flex items-center justify-between">
                        <div>
                            <h4 className="text-xs font-bold uppercase text-slate-600">Daftar Remisi</h4>
                            <p className="text-[11px] text-slate-500">Hanya remisi berstatus <strong>Disahkan</strong> yang mengurangi masa pidana final.</p>
                        </div>
                        <button type="button" onClick={addRemissionRow} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold cursor-pointer">
                            <Plus className="w-3.5 h-3.5" /> Tambah Baris Remisi
                        </button>
                    </div>

                    {/* Akumulasi Total Remisi Otomatis */}
                    {(() => {
                        const approvedDays = remissions
                            .filter((r) => r.status === 'disahkan')
                            .reduce((acc, r) => acc + (Number(r.tahun) * 360) + (Number(r.bulan) * 30) + Number(r.hari), 0);
                        const remBln = Math.floor(approvedDays / 30);
                        const remHr = approvedDays % 30;
                        return (
                            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span className="font-semibold text-slate-700">Akumulasi Total Remisi Disahkan:</span>
                                <span className="text-sm font-bold text-[#0F2942]">
                                    Total Remisi: {remBln} Bulan {remHr} Hari ({approvedDays} hari)
                                </span>
                            </div>
                        );
                    })()}

                    {remissions.length > 0 && (
                        <div className="overflow-x-auto border border-slate-200 rounded-xl">
                            <table className="w-full text-left border-collapse min-w-[760px]">
                                <thead>
                                    <tr className="bg-slate-50 text-[11px] font-semibold text-slate-600 border-b border-slate-200">
                                        <th className="py-2 px-2.5">No</th>
                                        <th className="py-2 px-2.5">Jenis Remisi</th>
                                        <th className="py-2 px-2.5 w-16">Thn</th>
                                        <th className="py-2 px-2.5 w-16">Bln</th>
                                        <th className="py-2 px-2.5 w-16">Hr</th>
                                        <th className="py-2 px-2.5">Total Hr</th>
                                        <th className="py-2 px-2.5">Nomor SK</th>
                                        <th className="py-2 px-2.5">Tanggal SK</th>
                                        <th className="py-2 px-2.5">Status</th>
                                        <th className="py-2 px-2.5">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-xs">
                                    {remissions.map((r, idx) => {
                                        const totalHr = (Number(r.tahun) * 360) + (Number(r.bulan) * 30) + Number(r.hari);
                                        return (
                                            <tr key={idx}>
                                                <td className="py-2 px-2.5 font-medium">{idx + 1}</td>
                                                <td className="py-2 px-2.5">
                                                    <input type="text" value={r.jenis_remisi} onChange={(e) => { const n = [...remissions]; n[idx].jenis_remisi = e.target.value; setRemissions(n); }} className="w-full px-2 py-1 border border-slate-300 rounded text-xs" />
                                                </td>
                                                <td className="py-2 px-2.5"><input type="number" min={0} value={r.tahun} onChange={(e) => { const n = [...remissions]; n[idx].tahun = Number(e.target.value); setRemissions(n); }} className="w-full px-2 py-1 border border-slate-300 rounded text-xs" /></td>
                                                <td className="py-2 px-2.5"><input type="number" min={0} max={11} value={r.bulan} onChange={(e) => { const n = [...remissions]; n[idx].bulan = Number(e.target.value); setRemissions(n); }} className="w-full px-2 py-1 border border-slate-300 rounded text-xs" /></td>
                                                <td className="py-2 px-2.5"><input type="number" min={0} max={29} value={r.hari} onChange={(e) => { const n = [...remissions]; n[idx].hari = Number(e.target.value); setRemissions(n); }} className="w-full px-2 py-1 border border-slate-300 rounded text-xs" /></td>
                                                <td className="py-2 px-2.5 font-semibold text-slate-700">{totalHr}</td>
                                                <td className="py-2 px-2.5"><input type="text" value={r.nomor_sk} onChange={(e) => { const n = [...remissions]; n[idx].nomor_sk = e.target.value; setRemissions(n); }} className="w-full px-2 py-1 border border-slate-300 rounded text-xs" /></td>
                                                <td className="py-2 px-2.5"><input type="date" value={r.tanggal_sk} onChange={(e) => { const n = [...remissions]; n[idx].tanggal_sk = e.target.value; setRemissions(n); }} className="w-full px-2 py-1 border border-slate-300 rounded text-xs" /></td>
                                                <td className="py-2 px-2.5">
                                                    <select value={r.status} onChange={(e) => { const n = [...remissions]; n[idx].status = e.target.value as any; setRemissions(n); }} className="px-2 py-1 border border-slate-300 rounded text-xs bg-white">
                                                        <option value="disahkan">Disahkan</option>
                                                        <option value="usulan">Usulan</option>
                                                        <option value="ditolak">Ditolak</option>
                                                    </select>
                                                </td>
                                                <td className="py-2 px-2.5">
                                                    <button type="button" onClick={() => setRemissions(remissions.filter((_, i) => i !== idx))} className="p-1 text-red-600 hover:bg-red-50 rounded"><Trash2 className="w-3.5 h-3.5" /></button>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                {/* Status Otomatis Syarat Substantif & Administratif (Read-only) */}
                <div className="pt-3 border-t border-slate-100">
                    <div className="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <h4 className="text-xs font-bold uppercase text-slate-600">Verifikasi Syarat Substantif &amp; Administratif</h4>
                        <span className="text-[11px] text-slate-500">Hasil otomatis sistem (tidak dapat diubah manual)</span>
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                        {[
                            { key: 'kelakuan_baik', label: 'Berkelakuan Baik' },
                            { key: 'mengikuti_program_pembinaan', label: 'Mengikuti Program Pembinaan' },
                            { key: 'penurunan_risiko', label: 'Penurunan Tingkat Risiko' },
                            { key: 'dokumen_administratif_lengkap', label: 'Dokumen Administratif Lengkap' },
                            { key: 'verifikasi_petugas', label: 'Telah Diverifikasi Petugas' },
                        ].map((item) => {
                            const active = (syarat as any)[item.key];
                            return (
                                <div
                                    key={item.key}
                                    className={`flex items-center justify-between gap-2 p-2.5 rounded-lg border select-none ${
                                        active
                                            ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900'
                                            : 'border-slate-200 bg-slate-50 text-slate-500'
                                    }`}
                                >
                                    <div className="flex items-center gap-2">
                                        <CheckCircle2 className={`w-4 h-4 shrink-0 ${active ? 'text-emerald-600' : 'text-slate-300'}`} />
                                        <span className="font-medium">{item.label}</span>
                                    </div>
                                    <span className={`text-[10px] font-semibold px-2 py-0.5 rounded-full ${active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'}`}>
                                        {active ? 'Otomatis' : 'Menunggu'}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                </div>

                {/* Action Buttons */}
                <div className="flex flex-col sm:flex-row flex-wrap gap-2.5 pt-3 border-t border-slate-200">
                    <button
                        type="button"
                        onClick={() => handleCalculate(false)}
                        disabled={loading}
                        className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-[#0F2942] hover:bg-[#163859] text-white text-sm font-semibold cursor-pointer disabled:opacity-60"
                    >
                        <Calculator className="w-4 h-4" />
                        {loading ? 'Menghitung...' : 'Hitung TELERAM & Ekspirasi'}
                    </button>

                    {inmateId && (
                        <button
                            type="button"
                            onClick={handleUpdateInmate}
                            disabled={updatingInmate}
                            className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold cursor-pointer disabled:opacity-60"
                        >
                            <RefreshCw className={`w-4 h-4 ${updatingInmate ? 'animate-spin' : ''}`} />
                            {updatingInmate ? 'Memperbarui...' : 'Perbarui Data'}
                        </button>
                    )}

                    <button
                        type="button"
                        onClick={handleSaveHistory}
                        disabled={saving}
                        className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold cursor-pointer disabled:opacity-60"
                    >
                        <Save className="w-4 h-4" />
                        {saving ? 'Menyimpan...' : 'Simpan Perhitungan'}
                    </button>

                    {result && (
                        <>
                            <button
                                type="button"
                                onClick={() => setTeleramModalOpen(true)}
                                className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-blue-700 text-blue-700 hover:bg-blue-50 text-sm font-semibold cursor-pointer"
                            >
                                <Search className="w-4 h-4" />
                                CEK PERHITUNGAN TELERAM
                            </button>
                            <button
                                type="button"
                                onClick={() => setFormulirModalOpen(true)}
                                className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-800 bg-slate-900 text-white hover:bg-slate-800 text-sm font-semibold cursor-pointer"
                            >
                                <FileText className="w-4 h-4" />
                                Preview Formulir (A4)
                            </button>
                        </>
                    )}
                </div>

                {savedCalcId && (
                    <div className="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs sm:text-sm text-emerald-800">
                        <div className="flex items-center gap-2">
                            <CheckCircle2 className="w-4 h-4 shrink-0" />
                            <span>Perhitungan berhasil disimpan ke riwayat permanen!</span>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <a href={`/api/calculations/${savedCalcId}/export/formulir-pdf`} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-900 text-white font-medium">
                                <FileText className="w-3.5 h-3.5" /> PDF Formulir A4
                            </a>
                            <a href={`/api/calculations/${savedCalcId}/export/pdf`} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 font-medium">
                                <FileText className="w-3.5 h-3.5" /> PDF Laporan Lengkap
                            </a>
                            <a href={`/api/calculations/${savedCalcId}/export/excel`} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 font-medium">
                                <Download className="w-3.5 h-3.5" /> Export Excel
                            </a>
                            <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 font-medium cursor-pointer">
                                <Printer className="w-3.5 h-3.5" /> Cetak
                            </button>
                        </div>
                    </div>
                )}
            </div>

            {/* Status Akurasi Validasi Berlapis (3 Tahap) */}
            {result?.validasi_berlapis && (
                <div className={`p-4 rounded-xl border text-xs sm:text-sm space-y-2 ${
                    result.validasi_berlapis.status_akurasi === 'VALID'
                        ? 'bg-emerald-50 border-emerald-300 text-emerald-900'
                        : result.validasi_berlapis.status_akurasi === 'TIDAK VALID'
                            ? 'bg-red-50 border-red-300 text-red-900'
                            : 'bg-amber-50 border-amber-300 text-amber-900'
                }`}>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="font-bold">
                            Status Akurasi Validasi 3 Tahap: {result.validasi_berlapis.status_akurasi}
                        </span>
                        <span className="text-xs font-medium">
                            Pembanding Independen: {result.validasi_berlapis.tahap_2_pembanding_lolos ? 'Lolos (0 selisih)' : 'Ditemukan Selisih'}
                        </span>
                    </div>
                    {result.validasi_berlapis.alasan_verifikasi.length > 0 && (
                        <ul className="list-disc pl-5 space-y-0.5 text-xs">
                            {result.validasi_berlapis.alasan_verifikasi.map((r, i) => <li key={i}>{r}</li>)}
                        </ul>
                    )}
                </div>
            )}

            {/* Peringatan Validasi */}
            {result && result.peringatan.length > 0 && (
                <div className="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm space-y-1">
                    <div className="flex items-center gap-2 font-bold">
                        <AlertTriangle className="w-4 h-4 shrink-0" />
                        Peringatan Validasi Sistem (Perlu Pemeriksaan Petugas)
                    </div>
                    <ul className="list-disc pl-5 space-y-0.5">
                        {result.peringatan.map((w, i) => (
                            <li key={i}>{w}</li>
                        ))}
                    </ul>
                </div>
            )}

            {/* 3 Kartu Utama Tahapan Masa Pidana (Selalu Tampil, '-' jika belum ada data) */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                {[
                    {
                        title: '1/3 MASA PIDANA',
                        pct: 33,
                        border: 'border-indigo-200',
                        badge: 'bg-indigo-50 text-indigo-800',
                        bar: 'bg-indigo-600',
                        data: result?.teleram_pecahan.sepertiga,
                    },
                    {
                        title: '1/2 MASA PIDANA',
                        pct: 50,
                        border: 'border-sky-200',
                        badge: 'bg-sky-50 text-sky-800',
                        bar: 'bg-sky-600',
                        data: result?.teleram_pecahan.seperdua,
                    },
                    {
                        title: '2/3 MASA PIDANA',
                        pct: 67,
                        border: 'border-emerald-200',
                        badge: 'bg-emerald-50 text-emerald-800',
                        bar: 'bg-emerald-600',
                        data: result?.teleram_pecahan.duapertiga,
                    },
                ].map((card) => {
                    const remDays = card.data?.remisi_hari ?? 0;
                    const remY = Math.floor(remDays / 360);
                    const remM = Math.floor((remDays % 360) / 30);
                    const remD = remDays % 30;
                    const sisa = card.data?.sisa_hari ?? 0;
                    const sY = Math.floor(Math.abs(sisa) / 360);
                    const sM = Math.floor((Math.abs(sisa) % 360) / 30);
                    const sD = Math.abs(sisa) % 30;

                    return (
                        <div
                            key={card.title}
                            className={`bg-white rounded-xl border ${card.border} p-4 sm:p-5 shadow-xs space-y-3 transition-all duration-300`}
                        >
                            <div className="flex items-center justify-between">
                                <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold ${card.badge}`}>
                                    {card.title}
                                </span>
                                <span className="text-xs font-semibold text-slate-400">{card.pct}%</span>
                            </div>

                            <p className="text-2xl sm:text-3xl font-extrabold text-[#0F2942] tracking-tight">
                                {card.data ? formatDateId(card.data.tanggal) : '-'}
                            </p>

                            <div className="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div
                                    className={`h-full rounded-full ${card.bar} transition-all duration-500`}
                                    style={{ width: card.data ? `${card.pct}%` : '0%' }}
                                />
                            </div>

                            <div className="text-xs text-slate-600 space-y-1 pt-2 border-t border-slate-100">
                                <div className="flex justify-between">
                                    <span>Masa Pidana:</span>
                                    <strong>{tahun} Thn {bulan} Bln {hari} Hri</strong>
                                </div>
                                <div className="flex justify-between">
                                    <span>Dikurangi Remisi:</span>
                                    <strong>{card.data ? `${remY} Thn ${remM} Bln ${remD} Hri` : '-'}</strong>
                                </div>
                                <div className="flex justify-between">
                                    <span>Hasil Akhir:</span>
                                    <strong>{card.data ? `${sY} Thn ${sM} Bln ${sD} Hri` : '-'}</strong>
                                </div>
                                {card.data && (
                                    <div className="text-[11px] text-slate-500 pt-1">{card.data.teleram.posisi}</div>
                                )}
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* Kartu Ekspirasi & Status Kelayakan */}
            {result && (
                <div className="space-y-5">
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        {/* D. Ekspirasi */}
                        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-2.5">
                            <p className="text-xs font-bold text-blue-800">D. EKSPIRASI &amp; RINCIAN SUBSIDER</p>
                            <div className="flex items-baseline justify-between">
                                <span className="text-xs text-slate-500">Ekspirasi Akhir:</span>
                                <span className="text-2xl font-bold text-[#0F2942]">{formatDateId(result.ekspirasi.ekspirasi_akhir)}</span>
                            </div>
                            <div className="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-100">
                                <div>Ekspirasi Awal: <strong>{formatDateId(result.ekspirasi.ekspirasi_awal)}</strong></div>
                                <div>Potong Tahanan: <strong>{result.ekspirasi.potah_label}</strong></div>
                                <div>Remisi Disahkan: <strong>{result.remisi.total_remisi_disahkan_label}</strong></div>
                                <div>Hasil Akhir (+Subsider): <strong>{formatDateId(result.ekspirasi.hasil_akhir_dengan_subsider)}</strong></div>
                            </div>
                            <div className="pt-2 border-t border-slate-100 text-xs space-y-1 text-slate-600">
                                <div>Subsider Denda: <strong>{result.ekspirasi.subsider.denda.label}</strong></div>
                                <div>Subsider Uang Pengganti: <strong>{result.ekspirasi.subsider.uang_pengganti.label}</strong></div>
                                <div>Subsider Restitusi: <strong>{result.ekspirasi.subsider.restitusi.label}</strong></div>
                            </div>
                        </div>

                        {/* E. Status Kelayakan */}
                        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3">
                            <p className="text-xs font-bold text-blue-800">E. STATUS KELAYAKAN USULAN</p>
                            <div className="space-y-2 text-xs">
                                {[result.kelayakan.pb, result.kelayakan.cb, result.kelayakan.cmb].map((prog) => (
                                    <div key={prog.program} className="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                                        <div>
                                            <p className="font-semibold text-slate-900">{prog.program}</p>
                                            <p className="text-[11px] text-slate-500">Perkiraan: {formatDateId(prog.tanggal_perkiraan)}</p>
                                        </div>
                                        <span className="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-900 text-right">
                                            {prog.status}
                                        </span>
                                    </div>
                                ))}
                            </div>
                            <p className="text-[11px] text-slate-500 italic">{result.kelayakan.catatan_hukum}</p>
                        </div>
                    </div>

                    {/* Timeline Interaktif */}
                    <TimelineViewer nodes={result.timeline} />
                </div>
            )}

            <TeleramDetailModal open={teleramModalOpen} onClose={() => setTeleramModalOpen(false)} result={result} />
            <FormulirCetakModal
                open={formulirModalOpen}
                onClose={() => setFormulirModalOpen(false)}
                inmate={inmates.find((i) => i.id === Number(inmateId)) || selectedInmate || {
                    nama_lengkap: manualNama || '...................................................',
                    nomor_register: manualNoReg || '...........................................',
                    jenis_perkara: manualPerkara || '.................................................',
                    nomor_putusan: manualNoPidana || '.............................................',
                    lama_pidana_tahun: tahun,
                    lama_pidana_bulan: bulan,
                    lama_pidana_hari: hari,
                    tanggal_awal_penahanan: tglAwal,
                    tanggal_putusan: tglPutusan,
                }}
                result={result}
                calculationId={savedCalcId}
            />
        </div>
    );
};

