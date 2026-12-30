import React, { useEffect, useRef, useState } from 'react';
import { Calendar, ChevronLeft, ChevronRight, Info, Pause, Play, Sparkles } from 'lucide-react';
import { formatDateId } from '../api';
import { TimelineNode } from '../types';

interface TimelineViewerProps {
    nodes: TimelineNode[];
}

const categoryStyle: Record<string, { badge: string; glow: string; dot: string }> = {
    penahanan: {
        badge: 'bg-gradient-to-r from-slate-700 to-slate-800 text-white shadow-sm',
        glow: 'from-slate-500/15 to-transparent',
        dot: 'bg-slate-700',
    },
    perkara: {
        badge: 'bg-gradient-to-r from-blue-700 to-blue-800 text-white shadow-sm',
        glow: 'from-blue-500/15 to-transparent',
        dot: 'bg-blue-700',
    },
    jeda: {
        badge: 'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-sm',
        glow: 'from-amber-500/20 to-transparent',
        dot: 'bg-amber-500',
    },
    remisi: {
        badge: 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-sm',
        glow: 'from-emerald-500/20 to-transparent',
        dot: 'bg-emerald-600',
    },
    pecahan: {
        badge: 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-sm',
        glow: 'from-indigo-500/20 to-transparent',
        dot: 'bg-indigo-600',
    },
    usulan: {
        badge: 'bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-sm',
        glow: 'from-sky-500/20 to-transparent',
        dot: 'bg-sky-600',
    },
    ekspirasi: {
        badge: 'bg-gradient-to-r from-[#0F2942] to-blue-900 text-white shadow-sm',
        glow: 'from-blue-900/20 to-transparent',
        dot: 'bg-[#0F2942]',
    },
};

export const TimelineViewer: React.FC<TimelineViewerProps> = ({ nodes }) => {
    const [activeIndex, setActiveIndex] = useState(0);
    const [isPlaying, setIsPlaying] = useState(true);
    const scrollContainerRef = useRef<HTMLDivElement | null>(null);
    const cardRefs = useRef<(HTMLButtonElement | null)[]>([]);

    useEffect(() => {
        setActiveIndex(0);
    }, [nodes]);

    useEffect(() => {
        if (!isPlaying || !nodes || nodes.length <= 1) return;
        const timer = window.setInterval(() => {
            setActiveIndex((prev) => (prev + 1) % nodes.length);
        }, 2800);
        return () => window.clearInterval(timer);
    }, [isPlaying, nodes]);

    useEffect(() => {
        const el = cardRefs.current[activeIndex];
        if (el && scrollContainerRef.current) {
            el.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
    }, [activeIndex]);

    if (!nodes || nodes.length === 0) {
        return (
            <div className="p-6 text-center text-sm text-slate-500 bg-white rounded-xl border border-slate-200">
                Belum ada titik timeline untuk ditampilkan. Jalankan perhitungan terlebih dahulu.
            </div>
        );
    }

    const selected = nodes[activeIndex] ?? nodes[0];
    const progressPct = nodes.length > 1 ? Math.round((activeIndex / (nodes.length - 1)) * 100) : 100;

    const handleSelect = (idx: number) => {
        setIsPlaying(false);
        setActiveIndex(idx);
    };

    const scrollByAmount = (dir: -1 | 1) => {
        if (!scrollContainerRef.current) return;
        scrollContainerRef.current.scrollBy({ left: dir * 280, behavior: 'smooth' });
    };

    return (
        <div className="bg-gradient-to-b from-white to-slate-50/90 rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-sm space-y-5 overflow-hidden">
            {/* Header & Controls */}
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div className="flex items-center gap-2.5">
                    <div className="w-9 h-9 rounded-xl bg-[#0F2942] text-white flex items-center justify-center shadow-sm">
                        <Calendar className="w-4 h-4" />
                    </div>
                    <div>
                        <h3 className="text-sm sm:text-base font-bold text-[#0F2942] flex items-center gap-1.5">
                            Timeline Masa Pidana Interaktif 3D
                            <Sparkles className="w-3.5 h-3.5 text-blue-600 animate-pulse" />
                        </h3>
                        <p className="text-xs text-slate-500">
                            Klik titik tahapan atau putar animasi untuk menelusuri perjalanan masa pidana
                        </p>
                    </div>
                </div>

                <div className="flex items-center gap-2 self-start sm:self-center">
                    <button
                        type="button"
                        onClick={() => setIsPlaying(!isPlaying)}
                        className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer border ${
                            isPlaying
                                ? 'bg-blue-50 text-blue-800 border-blue-200 hover:bg-blue-100'
                                : 'bg-[#0F2942] text-white border-[#0F2942] hover:bg-[#163859]'
                        }`}
                    >
                        {isPlaying ? <Pause className="w-3.5 h-3.5" /> : <Play className="w-3.5 h-3.5" />}
                        {isPlaying ? 'Jeda Animasi' : 'Putar Animasi'}
                    </button>

                    <div className="hidden md:flex items-center gap-1">
                        <button
                            type="button"
                            onClick={() => scrollByAmount(-1)}
                            className="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 cursor-pointer"
                            aria-label="Geser kiri"
                        >
                            <ChevronLeft className="w-4 h-4" />
                        </button>
                        <button
                            type="button"
                            onClick={() => scrollByAmount(1)}
                            className="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 cursor-pointer"
                            aria-label="Geser kanan"
                        >
                            <ChevronRight className="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>

            {/* Progress Bar */}
            <div className="space-y-1">
                <div className="flex justify-between text-[11px] font-medium text-slate-500">
                    <span>Tahap {activeIndex + 1} dari {nodes.length}: <strong className="text-[#0F2942]">{selected.label}</strong></span>
                    <span>{progressPct}%</span>
                </div>
                <div className="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                    <div
                        className="h-full rounded-full bg-gradient-to-r from-[#0F2942] via-blue-600 to-sky-400 transition-all duration-500"
                        style={{ width: `${Math.max(6, progressPct)}%` }}
                    />
                </div>
            </div>

            {/* Desktop Horizontal 3D Stage */}
            <div ref={scrollContainerRef} className="hidden md:block overflow-x-auto pt-6 pb-6 px-2 timeline-stage-3d">
                <div className="relative inline-flex items-center gap-5 min-w-full px-4">
                    {/* Animated 3D Track Line behind cards */}
                    <div className="absolute left-8 right-8 top-1/2 -translate-y-1/2 h-1.5 rounded-full timeline-track-x opacity-75 pointer-events-none" />

                    {nodes.map((node, idx) => {
                        const isActive = idx === activeIndex;
                        const style = categoryStyle[node.kategori] || categoryStyle.penahanan;
                        return (
                            <div key={node.key} className="relative z-10 flex items-center">
                                <button
                                    ref={(el) => { cardRefs.current[idx] = el; }}
                                    type="button"
                                    onClick={() => handleSelect(idx)}
                                    className={`relative w-44 p-3.5 rounded-2xl border text-center cursor-pointer bg-white timeline-card-3d ${
                                        isActive
                                            ? 'border-blue-600 ring-2 ring-blue-300/60 timeline-card-3d-active'
                                            : 'border-slate-200/90 hover:border-blue-400'
                                    }`}
                                >
                                    {/* Glossy 3D highlight */}
                                    <div className={`absolute inset-0 rounded-2xl bg-gradient-to-b ${style.glow} pointer-events-none`} />

                                    {/* Live pulsing beacon on active node */}
                                    {isActive && (
                                        <span className="absolute -top-1.5 -right-1.5 flex h-4 w-4">
                                            <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-500 opacity-75" />
                                            <span className="relative inline-flex rounded-full h-4 w-4 bg-blue-700 border-2 border-white" />
                                        </span>
                                    )}

                                    <div className="relative flex flex-col items-center">
                                        <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide ${style.badge}`}>
                                            {node.kategori}
                                        </span>
                                        <span className="mt-2 text-sm font-extrabold text-[#0F2942] tracking-tight">
                                            {formatDateId(node.tanggal)}
                                        </span>
                                        <span className="mt-1 text-xs font-semibold text-slate-700 line-clamp-2 min-h-[2rem] flex items-center">
                                            {node.label}
                                        </span>
                                    </div>
                                </button>
                            </div>
                        );
                    })}
                </div>
            </div>

            {/* Mobile Vertical 3D Timeline */}
            <div className="md:hidden relative space-y-3.5 pl-6 ml-2 timeline-stage-3d">
                <div className="absolute left-0 top-2 bottom-2 w-1 rounded-full timeline-track-y" />
                {nodes.map((node, idx) => {
                    const isActive = idx === activeIndex;
                    const style = categoryStyle[node.kategori] || categoryStyle.penahanan;
                    return (
                        <button
                            key={node.key}
                            type="button"
                            onClick={() => handleSelect(idx)}
                            className={`w-full text-left relative p-3.5 rounded-2xl border bg-white timeline-card-3d ${
                                isActive
                                    ? 'border-blue-600 ring-2 ring-blue-200 translate-x-1'
                                    : 'border-slate-200'
                            }`}
                        >
                            {/* Pulsing Node Dot */}
                            <span className="absolute -left-[31px] top-4 flex h-4 w-4 items-center justify-center">
                                {isActive && (
                                    <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-500 opacity-75" />
                                )}
                                <span className={`relative inline-flex rounded-full h-3.5 w-3.5 border-2 border-white shadow ${style.dot}`} />
                            </span>

                            <div className="flex items-center justify-between gap-2">
                                <span className="text-xs font-extrabold text-[#0F2942]">{formatDateId(node.tanggal)}</span>
                                <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${style.badge}`}>
                                    {node.kategori}
                                </span>
                            </div>
                            <p className="mt-1 text-sm font-semibold text-slate-800">{node.label}</p>
                        </button>
                    );
                })}
            </div>

            {/* Selected Node 3D Detail Banner */}
            <div className="p-4 rounded-2xl bg-[#0F2942] text-white shadow-md flex items-start gap-3 transition-all duration-300">
                <div className="w-8 h-8 rounded-lg bg-blue-500/25 border border-blue-400/30 flex items-center justify-center shrink-0 mt-0.5">
                    <Info className="w-4 h-4 text-sky-300" />
                </div>
                <div className="text-xs sm:text-sm min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-bold text-white">{selected.label}</span>
                        <span className="px-2 py-0.5 rounded-md bg-white/15 text-sky-200 text-[11px] font-mono">
                            {formatDateId(selected.tanggal)}
                        </span>
                    </div>
                    <p className="text-slate-200 mt-1 leading-relaxed">{selected.detail}</p>
                </div>
            </div>
        </div>
    );
};
