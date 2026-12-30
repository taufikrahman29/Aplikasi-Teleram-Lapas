import React from 'react';
import { Calculator, X } from 'lucide-react';
import { formatDateId } from '../api';
import { CalculationResult } from '../types';

interface TeleramDetailModalProps {
    open: boolean;
    onClose: () => void;
    result: CalculationResult | null;
}

export const TeleramDetailModal: React.FC<TeleramDetailModalProps> = ({ open, onClose, result }) => {
    if (!open || !result) return null;

    const { konversi_pidana, teleram_pecahan, jejak_perhitungan } = result;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-3 sm:p-4">
            <div className="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
                <div className="px-4 sm:px-6 py-4 bg-[#0F2942] text-white flex items-center justify-between">
                    <div className="flex items-center gap-2.5">
                        <Calculator className="w-5 h-5" />
                        <div>
                            <h3 className="text-sm sm:text-base font-bold">CEK PERHITUNGAN TELERAM</h3>
                            <p className="text-xs text-blue-200">Rincian Tahap Demi Tahap Kalender TELERAM &amp; SDP</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="p-1.5 rounded-lg hover:bg-white/10 text-white cursor-pointer"
                        aria-label="Tutup modal"
                    >
                        <X className="w-5 h-5" />
                    </button>
                </div>

                <div className="p-4 sm:p-6 overflow-y-auto space-y-5 text-sm">
                    {/* Ringkasan Awal & Konversi */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <p className="text-xs text-slate-500">Tanggal Acuan Awal</p>
                            <p className="text-base font-bold text-[#0F2942]">
                                {formatDateId(teleram_pecahan.tanggal_acuan)}
                            </p>
                            <p className="text-xs text-slate-600 mt-1">
                                Posisi TELERAM: {teleram_pecahan.teleram_awal.posisi}
                            </p>
                        </div>
                        <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <p className="text-xs text-slate-500">Konversi Masa Pidana (360 / 30)</p>
                            <p className="text-base font-bold text-[#0F2942]">{konversi_pidana.total_hari} Hari</p>
                            <p className="text-xs text-slate-600 mt-1">
                                {konversi_pidana.tahun} Thn ({konversi_pidana.konversi_tahun_hari} hr) +{' '}
                                {konversi_pidana.bulan} Bln ({konversi_pidana.konversi_bulan_hari} hr) +{' '}
                                {konversi_pidana.hari} Hr
                            </p>
                        </div>
                    </div>

                    {/* Rincian Pecahan 1/3, 1/2, 2/3 */}
                    <div>
                        <h4 className="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                            Pembagian, Pembulatan (FLOOR), Pengurangan Remisi &amp; Hasil Akhir
                        </h4>
                        <div className="space-y-2.5">
                            {(['sepertiga', 'seperdua', 'duapertiga'] as const).map((k) => {
                                const p = teleram_pecahan[k];
                                return (
                                    <div key={k} className="p-3.5 rounded-xl border border-slate-200 bg-white">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="font-bold text-[#0F2942]">{p.pecahan} Masa Pidana</span>
                                            <span className="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 font-bold text-xs">
                                                Hasil: {formatDateId(p.tanggal)}
                                            </span>
                                        </div>
                                        <p className="text-xs text-slate-600 mt-1 font-mono bg-slate-50 p-2 rounded">
                                            {p.rumus}
                                        </p>
                                        <p className="text-xs text-slate-500 mt-1">
                                            Koordinat TELERAM: {p.teleram.posisi}{' '}
                                            {p.teleram.tahun_kabisat ? '(Tahun Kabisat / Schrikkeljaren)' : ''}
                                        </p>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* Langkah Penjelasan */}
                    <div>
                        <h4 className="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                            Penjelasan Tahap Perhitungan
                        </h4>
                        <div className="space-y-2">
                            {jejak_perhitungan.langkah.map((step) => (
                                <div key={step.tahap} className="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                                    <p className="font-semibold text-[#0F2942]">{step.tahap}</p>
                                    <p className="text-slate-600 mt-0.5">{step.detail}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                <div className="px-4 sm:px-6 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-full sm:w-auto px-5 py-2 rounded-lg bg-[#0F2942] text-white text-sm font-medium cursor-pointer"
                    >
                        Tutup Rincian
                    </button>
                </div>
            </div>
        </div>
    );
};

