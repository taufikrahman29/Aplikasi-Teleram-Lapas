import React, { useState } from 'react';
import { Eye, EyeOff, Lock, ShieldCheck, User as UserIcon } from 'lucide-react';
import { api, extractErrorMessage } from '../api';
import { User } from '../types';

interface LoginPageProps {
    onSuccess: (user: User) => void;
}

export const LoginPage: React.FC<LoginPageProps> = ({ onSuccess }) => {
    const [username, setUsername] = useState('');
    const [password, setPassword] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setError(null);
        setLoading(true);
        try {
            const res = await api.post('/auth/login', { username, password });
            onSuccess(res.data.user);
        } catch (err) {
            setError(extractErrorMessage(err));
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen bg-slate-100 flex flex-col justify-center py-8 px-4 sm:px-6 lg:px-8">
            <div className="sm:mx-auto sm:w-full sm:max-w-md">
                <div className="flex justify-center">
                    <img
                        src="/images/logo-kemenimipas.png"
                        alt="Logo Kementerian Imigrasi dan Pemasyarakatan"
                        className="w-20 h-20 object-contain drop-shadow-sm"
                    />
                </div>
                <h1 className="mt-4 text-center text-2xl font-bold tracking-tight text-[#0F2942]">
                    REMISI CALCULATOR
                </h1>
                <p className="mt-1 text-center text-sm text-slate-600">
                    Sistem Perhitungan Usulan PB / CB / Remisi
                </p>
            </div>

            <div className="mt-6 sm:mx-auto sm:w-full sm:max-w-md">
                <div className="bg-white py-7 px-5 sm:px-8 shadow-sm rounded-2xl border border-slate-200">
                    <div className="flex items-center gap-2 pb-4 mb-5 border-b border-slate-100">
                        <ShieldCheck className="w-5 h-5 text-blue-700 shrink-0" />
                        <div>
                            <h2 className="text-sm font-semibold text-slate-800">Masuk Petugas Registrasi</h2>
                            <p className="text-xs text-slate-500">Gunakan akun resmi untuk mengakses data WBP &amp; TELERAM</p>
                        </div>
                    </div>

                    {error && (
                        <div className="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                            {error}
                        </div>
                    )}

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <label htmlFor="username" className="block text-sm font-medium text-slate-700 mb-1">
                                Username
                            </label>
                            <div className="relative">
                                <UserIcon className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    id="username"
                                    type="text"
                                    required
                                    autoComplete="username"
                                    value={username}
                                    onChange={(e) => setUsername(e.target.value)}
                                    placeholder="Masukkan username petugas"
                                    className="w-full pl-9 pr-3 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600"
                                />
                            </div>
                        </div>

                        <div>
                            <label htmlFor="password" className="block text-sm font-medium text-slate-700 mb-1">
                                Password
                            </label>
                            <div className="relative">
                                <Lock className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    required
                                    autoComplete="current-password"
                                    value={password}
                                    onChange={(e) => setPassword(e.target.value)}
                                    placeholder="Masukkan password"
                                    className="w-full pl-9 pr-10 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600"
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword(!showPassword)}
                                    className="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600"
                                    aria-label="Tampilkan password"
                                >
                                    {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            disabled={loading}
                            className="w-full py-2.5 px-4 bg-[#0F2942] hover:bg-[#163859] text-white font-medium rounded-lg text-sm transition-colors disabled:opacity-60 cursor-pointer"
                        >
                            {loading ? 'Memverifikasi...' : 'Masuk ke Sistem'}
                        </button>
                    </form>
                </div>
                <p className="mt-4 text-center text-xs text-slate-500">
                    Mesin Perhitungan Kalender TELERAM &amp; Kalkulator Ekspirasi SDP
                </p>
            </div>
        </div>
    );
};
