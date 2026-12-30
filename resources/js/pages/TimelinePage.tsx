import React, { useEffect, useState } from 'react';
import { Calendar } from 'lucide-react';
import { api } from '../api';
import { TimelineViewer } from '../components/TimelineViewer';
import { CalculationRecord, CalculationResult } from '../types';

interface TimelinePageProps {
    latestResult: CalculationResult | null;
}

export const TimelinePage: React.FC<TimelinePageProps> = ({ latestResult }) => {
    const [records, setRecords] = useState<CalculationRecord[]>([]);
    const [selectedRecord, setSelectedRecord] = useState<CalculationRecord | null>(null);

    useEffect(() => {
        api.get('/calculations', { params: { per_page: 20 } }).then((res) => {
            const list: CalculationRecord[] = res.data.data || [];
            setRecords(list);
            if (!latestResult && list.length > 0) {
                setSelectedRecord(list[0]);
            }
        });
    }, [latestResult]);

    const activeNodes = selectedRecord?.result_snapshot?.timeline || latestResult?.timeline || [];

    return (
        <div className="space-y-5">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 className="text-lg sm:text-xl font-bold text-[#0F2942]">Timeline Masa Pidana</h2>
                    <p className="text-xs sm:text-sm text-slate-500">
                        Visualisasi tahapan penahanan, putusan, remisi, 1/3, 1/2, 2/3, dan ekspirasi
                    </p>
                </div>
                {records.length > 0 && (
                    <select
                        value={selectedRecord?.id ?? ''}
                        onChange={(e) => {
                            const found = records.find((r) => r.id === Number(e.target.value)) || null;
                            setSelectedRecord(found);
                        }}
                        className="px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white"
                    >
                        <option value="">-- Pilih Riwayat Perhitungan --</option>
                        {records.map((r) => (
                            <option key={r.id} value={r.id}>
                                {r.inmate?.nama_lengkap} (v{r.version})
                            </option>
                        ))}
                    </select>
                )}
            </div>

            <TimelineViewer nodes={activeNodes} />

            {activeNodes.length === 0 && (
                <div className="p-4 rounded-xl bg-blue-50 border border-blue-200 flex items-center gap-2.5 text-xs sm:text-sm text-blue-800">
                    <Calendar className="w-4 h-4 shrink-0" />
                    Lakukan perhitungan di menu <strong>Perhitungan Remisi</strong> terlebih dahulu untuk menampilkan timeline WBP.
                </div>
            )}
        </div>
    );
};

