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
                        <h3 className="text-sm sm:text-base font-bold">Preview Formulir Cetak (A4 Hitam Putih)</h3>
                        <p className="text-[11px] text-blue-200">Sesuai format kertas resmi Daftar Perhitungan Usulan PB / CB</p>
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
                    <div className="mx-auto bg-white text-black border border-slate-300 shadow-sm p-6 sm:p-10 max-w-[794px] text-[13px] leading-snug font-sans">
                        <table className="w-full border-collapse">
                            <tbody>
                                <tr>
                                    <td className="w-[30%] py-0.5">DAFTAR</td>
                                    <td className="w-[4%] text-center">:</td>
                                    <td className="font-bold">Perhitungan Usulan Pembebasan Bersyarat / Cuti Bersyarat.</td>
                                </tr>
                                <tr>
                                    <td />
                                    <td />
                                    <td className="border-b border-dotted border-black py-0.5 font-bold">
                                        a.n. {inmate?.nama_lengkap || '................................'} {inmate?.bin_binti || ''}
                                    </td>
                                </tr>
                                <tr>
                                    <td className="pl-4 py-0.5">No. Register</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black">{inmate?.nomor_register || '-'}</td>
                                </tr>
                                <tr>
                                    <td className="pl-4 py-0.5">Perkara</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black">{inmate?.jenis_perkara || '-'}</td>
                                </tr>
                                <tr>
                                    <td className="pl-4 py-0.5">Pidana</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black">
                                        {tahunPidana} Tahun {bulanPidana} Bulan {hariPidana > 0 ? `${hariPidana} Hari` : ''}
                                    </td>
                                </tr>
                                <tr>
                                    <td className="pl-4 py-0.5">No. Pidana</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black">{inmate?.nomor_putusan || '-'}</td>
                                </tr>
                                <tr>
                                    <td className="pl-4 py-0.5">Denda / Subsider</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black">
                                        {result.ekspirasi.subsider.denda.total_hari > 0
                                            ? result.ekspirasi.subsider.denda.label
                                            : '-'}
                                    </td>
                                </tr>
                                <tr>
                                    <td className="pl-4 py-0.5">Tanggal Ekspirasi</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black font-bold">
                                        {fmtDateDash(result.ekspirasi.ekspirasi_awal)}
                                    </td>
                                </tr>
                                <tr>
                                    <td className="pl-4 py-0.5">Tgl 2/3 SDP</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black">{fmtDateDash(f23.tanggal)}</td>
                                </tr>
                            </tbody>
                        </table>

                        <div className="border-t border-black my-3" />

                        <table className="w-full border-collapse">
                            <tbody>
                                <tr>
                                    <td className="w-[30%] py-0.5">Ditahan</td>
                                    <td className="w-[4%] text-center">:</td>
                                    <td className="border-b border-dotted border-black">{fmtDateDash(inmate?.tanggal_awal_penahanan)}</td>
                                </tr>
                                <tr>
                                    <td className="py-0.5">Diputus</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black">{fmtDateDash(inmate?.tanggal_putusan)}</td>
                                </tr>
                            </tbody>
                        </table>

                        <div className="my-3">
                            <table className="w-full border-collapse">
                                <tbody>
                                    {Array.from({ length: rowsCount }).map((_, i) => {
                                        const r = remItems[i];
                                        return (
                                            <tr key={i}>
                                                <td className="w-[30%] py-0.5">
                                                    Remisi{' '}
                                                    <span className="inline-block min-w-[100px] border-b border-dotted border-black">
                                                        {r ? r.jenis_remisi : ''}
                                                    </span>
                                                </td>
                                                <td className="w-[4%] text-center">:</td>
                                                <td className="py-0.5">
                                                    <span className="inline-block min-w-[24px] text-center border-b border-dotted border-black">
                                                        {r && r.tahun > 0 ? r.tahun : ''}
                                                    </span>{' '}
                                                    Tahun{' '}
                                                    <span className="inline-block min-w-[24px] text-center border-b border-dotted border-black">
                                                        {r && r.bulan > 0 ? r.bulan : ''}
                                                    </span>{' '}
                                                    Bulan{' '}
                                                    <span className="inline-block min-w-[24px] text-center border-b border-dotted border-black">
                                                        {r && r.hari > 0 ? r.hari : ''}
                                                    </span>{' '}
                                                    Hari.
                                                </td>
                                            </tr>
                                        );
                                    })}
                                    <tr className="font-bold">
                                        <td className="py-1">TOTAL REMISI</td>
                                        <td className="text-center">:</td>
                                        <td className="py-1">
                                            {totalRemMonths} BULAN {remYmd.d} HARI ({remYmd.y} Thn {remYmd.m} Bln {remYmd.d} Hr)
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div className="my-2 font-bold">
                            Pidana : {tahunPidana} Tahun {bulanPidana} Bulan {hariPidana} Hari
                        </div>

                        {/* 1/3, 1/2, 2/3 Vertikal */}
                        {[
                            { label: '1/3 Masa Pidana', sub: '1/3 Pidana - Remisi', k: k13, s: s13, date: f13.tanggal, frac: '1/3' },
                            { label: '1/2 Masa Pidana', sub: '1/2 Pidana - Remisi', k: k12, s: s12, date: f12.tanggal, frac: '1/2' },
                            { label: '2/3 Masa Pidana', sub: '2/3 Pidana - Remisi', k: k23, s: s23, date: f23.tanggal, frac: '2/3' },
                        ].map((sec) => (
                            <div key={sec.label} className="mt-3">
                                <table className="w-full border-collapse">
                                    <tbody>
                                        <tr>
                                            <td className="w-[30%] font-bold">{sec.label}</td>
                                            <td className="w-[4%] text-center">:</td>
                                            <td>
                                                {sec.frac} × {tahunPidana} Thn {bulanPidana} Bln {hariPidana} Hr ={' '}
                                                <strong>{sec.k.y} Tahun {sec.k.m} Bulan {sec.k.d} Hari</strong>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>{sec.sub}</td>
                                            <td className="text-center">:</td>
                                            <td>
                                                {sec.k.y} Thn {sec.k.m} Bln {sec.k.d} Hr − {remYmd.y} Thn {remYmd.m} Bln {remYmd.d} Hr
                                            </td>
                                        </tr>
                                        <tr>
                                            <td />
                                            <td className="text-center">:</td>
                                            <td className="font-bold">{sec.s.y} Tahun {sec.s.m} Bulan {sec.s.d} Hari</td>
                                        </tr>
                                        <tr>
                                            <td />
                                            <td className="text-center">:</td>
                                            <td>
                                                <span className="inline-block min-w-[170px] border-b border-dotted border-black font-bold">
                                                    {fmtDateDash(sec.date)}
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        ))}

                        <div className="border-t border-black my-3" />

                        <table className="w-full border-collapse">
                            <tbody>
                                <tr>
                                    <td className="w-[30%] font-bold py-0.5">Ekspirasi PB / CMB / CB</td>
                                    <td className="w-[4%] text-center">:</td>
                                    <td className="border-b border-dotted border-black font-bold">{fmtDateDash(f23.tanggal)}</td>
                                </tr>
                                <tr>
                                    <td className="font-bold py-0.5">Ekspirasi Setelah Remisi</td>
                                    <td className="text-center">:</td>
                                    <td className="border-b border-dotted border-black font-bold">
                                        {fmtDateDash(result.ekspirasi.ekspirasi_akhir)}
                                        {result.ekspirasi.subsider.total_hari > 0
                                            ? ` (+ Subsider = ${fmtDateDash(result.ekspirasi.hasil_akhir_dengan_subsider)})`
                                            : ''}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    );
};

