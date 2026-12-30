import React from 'react';
import { FileText, Printer, X } from 'lucide-react';
import { CalculationResult, Inmate } from '../types';

interface FormulirCetakModalProps {
    open: boolean;
    onClose: () => void;
    inmate: Partial<Inmate> | null;
    result: CalculationResult | null;
    calculationId?: number | null;
}

const fmtDateDash = (d?: string | null): string => {
    if (!d) return '.... - .... - ........';
    const p = d.split('T')[0].split('-');
    return p.length === 3 ? `${p[2]} - ${p[1]} - ${p[0]}` : d;
};

const splitYmd = (days: number) => {
    const abs = Math.abs(days);
    return {
        y: Math.floor(abs / 360),
        m: Math.floor((abs % 360) / 30),
        d: abs % 30,
    };
};

export const FormulirCetakModal: React.FC<FormulirCetakModalProps> = ({
    open,
    onClose,
    inmate,
    result,
    calculationId,
}) => {
    if (!open || !result) return null;

    const remItems = (result.remisi?.items || []).filter((r) => r.status === 'disahkan');
    const totalRemDays = result.remisi?.total_remisi_disahkan_hari || 0;
    const remYmd = splitYmd(totalRemDays);
    const totalRemMonths = remYmd.y * 12 + remYmd.m;

    const f13 = result.teleram_pecahan.sepertiga;
    const f12 = result.teleram_pecahan.seperdua;
    const f23 = result.teleram_pecahan.duapertiga;

    const k13 = splitYmd(f13.hari_kotor);
    const s13 = splitYmd(f13.sisa_hari);
    const k12 = splitYmd(f12.hari_kotor);
    const s12 = splitYmd(f12.sisa_hari);
    const k23 = splitYmd(f23.hari_kotor);
    const s23 = splitYmd(f23.sisa_hari);

    const rowsCount = Math.max(5, remItems.length);
    const tahunPidana = inmate?.lama_pidana_tahun ?? result.konversi_pidana.tahun;
    const bulanPidana = inmate?.lama_pidana_bulan ?? result.konversi_pidana.bulan;
    const hariPidana = inmate?.lama_pidana_hari ?? result.konversi_pidana.hari;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-2 sm:p-4">
            <div className="bg-white rounded-2xl shadow-2xl border border-slate-300 w-full max-w-4xl max-h-[94vh] flex flex-col overflow-hidden">
                {/* Modal Toolbar (no-print) */}
                <div className="px-4 sm:px-6 py-3 bg-[#0F2942] text-white flex flex-wrap items-center justify-between gap-2 no-print">
                    <div>
                        <h3 className="text-sm sm:text-base font-bold">PREVIEW SUSUNAN DOKUMEN A4</h3>
                        <p className="text-[11px] text-blue-200">PERHITUNGAN USULAN PEMBEBASAN BERSYARAT / CUTI BERSYARAT</p>
                    </div>
                    <div className="flex items-center gap-2">
                        {calculationId && (
                            <a
                                href={`/api/calculations/${calculationId}/export/formulir-pdf`}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white text-[#0F2942] text-xs font-semibold"
                            >
                                <FileText className="w-3.5 h-3.5" /> Download PDF
                            </a>
                        )}
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer"
                        >
                            <Printer className="w-3.5 h-3.5" /> Cetak Formulir
                        </button>
                        <button
                            type="button"
                            onClick={onClose}
                            className="p-1.5 rounded-lg hover:bg-white/10 text-white cursor-pointer"
                            aria-label="Tutup preview"
                        >
                            <X className="w-5 h-5" />
                        </button>
                    </div>
                </div>

                {/* Black & White A4 Paper Preview */}
                <div className="p-4 sm:p-8 overflow-y-auto bg-slate-100">
                    <div className="mx-auto bg-white text-black border border-slate-300 shadow-sm p-6 sm:p-10 max-w-[794px] text-[13px] leading-snug font-sans space-y-4">
                        <div className="text-center border-b-2 border-black pb-2">
                            <p className="font-bold text-sm tracking-wide uppercase">
                                PERHITUNGAN USULAN PEMBEBASAN BERSYARAT / CUTI BERSYARAT
                            </p>
                        </div>

                        {/* IDENTITAS NARAPIDANA */}
                        <div className="space-y-1">
                            <p className="font-bold text-xs uppercase tracking-wide mb-1.5">IDENTITAS NARAPIDANA</p>
                            <table className="w-full border-collapse">
                                <tbody>
                                    <tr>
                                        <td className="w-[28%] py-0.5">Nama</td>
                                        <td className="w-[3%]">:</td>
                                        <td className="border-b border-dotted border-black font-semibold">
                                            {inmate?.nama_lengkap || '...................................................'} {inmate?.bin_binti || ''}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="py-0.5">No. Register</td>
                                        <td>:</td>
                                        <td className="border-b border-dotted border-black">{inmate?.nomor_register || '...........................................'}</td>
                                    </tr>
                                    <tr>
                                        <td className="py-0.5">Perkara</td>
                                        <td>:</td>
                                        <td className="border-b border-dotted border-black">{inmate?.jenis_perkara || '.................................................'}</td>
                                    </tr>
                                    <tr>
                                        <td className="py-0.5">Pidana</td>
                                        <td>:</td>
                                        <td className="border-b border-dotted border-black">
                                            {tahunPidana} Tahun {bulanPidana} Bulan {hariPidana > 0 ? `${hariPidana} Hari` : ''}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="py-0.5">No. Pidana</td>
                                        <td>:</td>
                                        <td className="border-b border-dotted border-black">{inmate?.nomor_putusan || '.............................................'}</td>
                                    </tr>
                                    <tr>
                                        <td className="py-0.5">Denda / Subsider</td>
                                        <td>:</td>
                                        <td className="border-b border-dotted border-black">
                                            {result.ekspirasi.subsider.denda.total_hari > 0
                                                ? result.ekspirasi.subsider.denda.label
                                                : '-'}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="py-0.5">Tanggal Ekspirasi</td>
                                        <td>:</td>
                                        <td className="border-b border-dotted border-black font-bold">{fmtDateDash(result.ekspirasi.ekspirasi_awal)}</td>
                                    </tr>
                                    <tr>
                                        <td className="py-0.5">Tgl 2/3 SDP</td>
                                        <td>:</td>
                                        <td className="border-b border-dotted border-black">{fmtDateDash(f23.tanggal)}</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div className="pt-1.5 flex flex-wrap gap-x-8 gap-y-1">
                                <div>
                                    Ditahan: <span className="border-b border-dotted border-black inline-block min-w-[110px] font-medium">{fmtDateDash(inmate?.tanggal_awal_penahanan)}</span>
                                </div>
                                <div>
                                    Diputus: <span className="border-b border-dotted border-black inline-block min-w-[110px] font-medium">{fmtDateDash(inmate?.tanggal_putusan)}</span>
                                </div>
                            </div>
                        </div>

                        {/* RIWAYAT REMISI */}
                        <div>
                            <p className="font-bold text-xs uppercase tracking-wide mb-1.5">RIWAYAT REMISI</p>
                            <table className="w-full border border-black border-collapse text-xs">
                                <thead>
                                    <tr className="border-b border-black">
                                        <th className="py-1 px-2 text-left border-r border-black">Jenis</th>
                                        <th className="py-1 px-2 text-center border-r border-black w-24">Bulan</th>
                                        <th className="py-1 px-2 text-center w-24">Hari</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {Array.from({ length: rowsCount }).map((_, i) => {
                                        const r = remItems[i];
                                        const bln = r ? (r.tahun * 12 + r.bulan) : null;
                                        return (
                                            <tr key={i} className="border-b border-dotted border-black">
                                                <td className="py-1 px-2 border-r border-black">
                                                    {r ? `${r.jenis_remisi}${r.nomor_sk ? ` (${r.nomor_sk})` : ''}` : `Remisi ${i + 1}`}
                                                </td>
                                                <td className="py-1 px-2 text-center border-r border-black">{r ? bln : '...'}</td>
                                                <td className="py-1 px-2 text-center">{r ? r.hari : '...'}</td>
                                            </tr>
                                        );
                                    })}
                                    <tr className="border-t border-black font-bold">
                                        <td className="py-1 px-2 border-r border-black">Total</td>
                                        <td className="py-1 px-2 text-center border-r border-black">{totalRemMonths} Bulan</td>
                                        <td className="py-1 px-2 text-center">{remYmd.d} Hari</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {/* PERHITUNGAN MASA PIDANA */}
                        <div className="space-y-3">
                            <p className="font-bold text-xs uppercase tracking-wide border-b border-black pb-1">PERHITUNGAN MASA PIDANA</p>

                            {[
                                { label: '1/3 Masa Pidana', pLabel: '1/3 Pidana', k: k13, s: s13, date: f13.tanggal },
                                { label: '1/2 Masa Pidana', pLabel: '1/2 Pidana', k: k12, s: s12, date: f12.tanggal },
                                { label: '2/3 Masa Pidana', pLabel: '2/3 Pidana', k: k23, s: s23, date: f23.tanggal },
                            ].map((sec) => (
                                <div key={sec.label} className="pl-2 space-y-0.5">
                                    <p className="font-bold">{sec.label}</p>
                                    <p>{sec.pLabel}: {sec.k.y} Tahun {sec.k.m} Bulan {sec.k.d} Hari</p>
                                    <p>Dikurangi Remisi: {remYmd.y} Tahun {remYmd.m} Bulan {remYmd.d} Hari</p>
                                    <p>Hasil: <strong>{sec.s.y} Tahun {sec.s.m} Bulan {sec.s.d} Hari</strong></p>
                                    <p>
                                        Tanggal:{' '}
                                        <span className="inline-block min-w-[160px] border-b border-dotted border-black font-bold">
                                            {fmtDateDash(sec.date)}
                                        </span>
                                    </p>
                                </div>
                            ))}
                        </div>

                        {/* HASIL AKHIR */}
                        <div className="border-t-2 border-black pt-2 space-y-1">
                            <p className="font-bold text-xs uppercase tracking-wide">HASIL AKHIR</p>
                            <p>
                                Ekspirasi PB / CMB / CB:{' '}
                                <span className="inline-block min-w-[160px] border-b border-dotted border-black font-bold">
                                    {fmtDateDash(f23.tanggal)}
                                </span>
                            </p>
                            <p>
                                Ekspirasi Setelah Remisi:{' '}
                                <span className="inline-block min-w-[160px] border-b border-dotted border-black font-bold">
                                    {fmtDateDash(result.ekspirasi.ekspirasi_akhir)}
                                    {result.ekspirasi.subsider.total_hari > 0
                                        ? ` (+ Subsider = ${fmtDateDash(result.ekspirasi.hasil_akhir_dengan_subsider)})`
                                        : ''}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};
