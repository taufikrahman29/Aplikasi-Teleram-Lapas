import React, { useEffect, useState } from 'react';
import { Database, KeyRound, Plus, Shield, UserCheck } from 'lucide-react';
import { api, extractErrorMessage, formatDateId } from '../api';
import { User } from '../types';

interface SettingsPageProps {
    user: User;
    onUserUpdated: (user: User) => void;
}

export const SettingsPage: React.FC<SettingsPageProps> = ({ user, onUserUpdated }) => {
    const isAdmin = user.role === 'super_admin' || user.role === 'admin';

    const [currentPassword, setCurrentPassword] = useState('');
    const [newPassword, setNewPassword] = useState('');
    const [confirmPassword, setConfirmPassword] = useState('');
    const [pwMsg, setPwMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

    const [users, setUsers] = useState<User[]>([]);
    const [auditLogs, setAuditLogs] = useState<any[]>([]);
    const [settings, setSettings] = useState<Record<string, string>>({});
    const [newOfficer, setNewOfficer] = useState({ name: '', username: '', password: '', role: 'petugas', jabatan: 'Petugas Registrasi' });

    useEffect(() => {
        api.get('/settings').then((res) => setSettings(res.data.data || {}));
        if (isAdmin) {
            api.get('/admin/users').then((res) => setUsers(res.data.data || []));
            api.get('/admin/audit-logs').then((res) => setAuditLogs(res.data.data || []));
        }
    }, [isAdmin]);

    const handleChangePassword = async (e: React.FormEvent) => {
        e.preventDefault();
        setPwMsg(null);
        try {
            const res = await api.post('/auth/change-password', {
                current_password: currentPassword,
                new_password: newPassword,
                new_password_confirmation: confirmPassword,
            });
            setPwMsg({ type: 'ok', text: res.data.message });
            setCurrentPassword('');
            setNewPassword('');
            setConfirmPassword('');
            onUserUpdated(res.data.user);
        } catch (err) {
            setPwMsg({ type: 'err', text: extractErrorMessage(err) });
        }
    };

    const handleCreateUser = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await api.post('/admin/users', newOfficer);
            setNewOfficer({ name: '', username: '', password: '', role: 'petugas', jabatan: 'Petugas Registrasi' });
            const res = await api.get('/admin/users');
            setUsers(res.data.data || []);
        } catch (err) {
            alert(extractErrorMessage(err));
        }
    };

    const handleSaveSettings = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            const res = await api.put('/admin/settings', { settings });
            setSettings(res.data.data || {});
            alert('Pengaturan aplikasi berhasil disimpan.');
        } catch (err) {
            alert(extractErrorMessage(err));
        }
    };

    return (
        <div className="space-y-6">
            <div>
                <h2 className="text-lg sm:text-xl font-bold text-[#0F2942]">Pengaturan &amp; Keamanan</h2>
                <p className="text-xs sm:text-sm text-slate-500">Profil akun petugas, manajemen akses, audit log, dan backup database</p>
            </div>

            {/* Profil & Ubah Password */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3">
                    <div className="flex items-center gap-2.5 pb-3 border-b border-slate-100">
                        <UserCheck className="w-5 h-5 text-blue-700" />
                        <h3 className="text-sm font-bold text-[#0F2942]">Profil Petugas / Administrator</h3>
                    </div>
                    <div className="grid grid-cols-2 gap-3 text-xs sm:text-sm">
                        <div><span className="text-slate-500">Nama:</span><p className="font-semibold">{user.name}</p></div>
                        <div><span className="text-slate-500">Username:</span><p className="font-mono font-semibold">{user.username}</p></div>
                        <div><span className="text-slate-500">Jabatan:</span><p className="font-semibold">{user.jabatan}</p></div>
                        <div><span className="text-slate-500">Status Akun:</span><p className="font-semibold uppercase text-emerald-700">{user.status}</p></div>
                        <div className="col-span-2">
                            <span className="text-slate-500">Terakhir Login:</span>
                            <p className="font-medium">{user.last_login_at ? new Date(user.last_login_at).toLocaleString('id-ID') : 'Baru saja'}</p>
                        </div>
                    </div>
                </div>

                <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
                    <div className="flex items-center gap-2.5 pb-3 border-b border-slate-100 mb-3">
                        <KeyRound className="w-5 h-5 text-blue-700" />
                        <h3 className="text-sm font-bold text-[#0F2942]">Ubah Password Akun</h3>
                    </div>
                    {pwMsg && (
                        <div className={`mb-3 p-2.5 rounded-lg text-xs ${pwMsg.type === 'ok' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200'}`}>
                            {pwMsg.text}
                        </div>
                    )}
                    <form onSubmit={handleChangePassword} className="space-y-3">
                        <input type="password" required placeholder="Password saat ini" value={currentPassword} onChange={(e) => setCurrentPassword(e.target.value)} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                        <input type="password" required minLength={8} placeholder="Password baru (min. 8 karakter)" value={newPassword} onChange={(e) => setNewPassword(e.target.value)} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                        <input type="password" required minLength={8} placeholder="Konfirmasi password baru" value={confirmPassword} onChange={(e) => setConfirmPassword(e.target.value)} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                        <button type="submit" className="w-full sm:w-auto px-4 py-2 rounded-lg bg-[#0F2942] text-white text-sm font-medium cursor-pointer">
                            Simpan Password Baru
                        </button>
                    </form>
                </div>
            </div>

            {/* Admin Only Sections */}
            {isAdmin && (
                <>
                    {/* Pengaturan Aplikasi & Backup */}
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        <form onSubmit={handleSaveSettings} className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3">
                            <h3 className="text-sm font-bold text-[#0F2942]">Pengaturan Instansi &amp; Laporan</h3>
                            <div>
                                <label className="block text-xs text-slate-600 mb-1">Nama Instansi / UPT</label>
                                <input type="text" value={settings.nama_instansi || ''} onChange={(e) => setSettings({ ...settings, nama_instansi: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                            </div>
                            <div>
                                <label className="block text-xs text-slate-600 mb-1">Kota Instansi</label>
                                <input type="text" value={settings.kota_instansi || ''} onChange={(e) => setSettings({ ...settings, kota_instansi: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                            </div>
                            <div>
                                <label className="block text-xs text-slate-600 mb-1">Jabatan Penandatangan Laporan</label>
                                <input type="text" value={settings.kepala_seksi_registrasi || ''} onChange={(e) => setSettings({ ...settings, kepala_seksi_registrasi: e.target.value })} className="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" />
                            </div>
                            <button type="submit" className="px-4 py-2 rounded-lg bg-[#0F2942] text-white text-sm font-medium cursor-pointer">
                                Simpan Pengaturan
                            </button>
                        </form>

                        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs flex flex-col justify-between space-y-4">
                            <div>
                                <div className="flex items-center gap-2 text-[#0F2942] font-bold text-sm mb-2">
                                    <Database className="w-5 h-5 text-blue-700" />
                                    Backup Database &amp; Keamanan Data
                                </div>
                                <p className="text-xs text-slate-600 leading-relaxed">
                                    Unduh salinan lengkap data Warga Binaan, riwayat penahanan, remisi, riwayat perhitungan versi, pengaturan, dan audit log dalam format terstruktur JSON.
                                </p>
                            </div>
                            <a
                                href="/api/admin/backup"
                                className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold"
                            >
                                <Database className="w-4 h-4" />
                                Unduh Backup Database Sekarang
                            </a>
                        </div>
                    </div>

                    {/* Manajemen Akun Petugas */}
                    <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
                        <div className="flex items-center gap-2 font-bold text-sm text-[#0F2942]">
                            <Shield className="w-5 h-5 text-blue-700" />
                            Manajemen Akun Petugas &amp; Hak Akses
                        </div>
                        <form onSubmit={handleCreateUser} className="grid grid-cols-1 md:grid-cols-5 gap-2.5">
                            <input type="text" required placeholder="Nama lengkap" value={newOfficer.name} onChange={(e) => setNewOfficer({ ...newOfficer, name: e.target.value })} className="px-3 py-2 border border-slate-300 rounded-lg text-xs" />
                            <input type="text" required placeholder="Username" value={newOfficer.username} onChange={(e) => setNewOfficer({ ...newOfficer, username: e.target.value })} className="px-3 py-2 border border-slate-300 rounded-lg text-xs" />
                            <input type="password" required minLength={8} placeholder="Password awal" value={newOfficer.password} onChange={(e) => setNewOfficer({ ...newOfficer, password: e.target.value })} className="px-3 py-2 border border-slate-300 rounded-lg text-xs" />
                            <select value={newOfficer.role} onChange={(e) => setNewOfficer({ ...newOfficer, role: e.target.value })} className="px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white">
                                <option value="petugas">Petugas</option>
                                <option value="admin">Administrator</option>
                                <option value="super_admin">Super Administrator</option>
                            </select>
                            <button type="submit" className="inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg bg-[#0F2942] text-white text-xs font-medium cursor-pointer">
                                <Plus className="w-3.5 h-3.5" /> Tambah Petugas
                            </button>
                        </form>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs border-collapse min-w-[520px]">
                                <thead>
                                    <tr className="bg-slate-50 border-b border-slate-200 text-slate-600">
                                        <th className="py-2 px-3">Nama</th>
                                        <th className="py-2 px-3">Username</th>
                                        <th className="py-2 px-3">Role</th>
                                        <th className="py-2 px-3">Jabatan</th>
                                        <th className="py-2 px-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {users.map((u) => (
                                        <tr key={u.id}>
                                            <td className="py-2 px-3 font-semibold">{u.name}</td>
                                            <td className="py-2 px-3 font-mono">{u.username}</td>
                                            <td className="py-2 px-3">{u.role}</td>
                                            <td className="py-2 px-3">{u.jabatan}</td>
                                            <td className="py-2 px-3"><span className="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-medium">{u.status}</span></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Audit Log */}
                    <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3">
                        <h3 className="text-sm font-bold text-[#0F2942]">Audit Log Aktivitas Sistem</h3>
                        <div className="overflow-x-auto max-h-72">
                            <table className="w-full text-left text-xs border-collapse min-w-[600px]">
                                <thead>
                                    <tr className="bg-slate-50 border-b border-slate-200 text-slate-600">
                                        <th className="py-2 px-3">Waktu</th>
                                        <th className="py-2 px-3">Pengguna</th>
                                        <th className="py-2 px-3">Aksi</th>
                                        <th className="py-2 px-3">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {auditLogs.map((log) => (
                                        <tr key={log.id}>
                                            <td className="py-2 px-3 text-slate-500 whitespace-nowrap">{formatDateId(log.created_at)}</td>
                                            <td className="py-2 px-3 font-medium">{log.user_name}</td>
                                            <td className="py-2 px-3 font-mono text-blue-800">{log.action}</td>
                                            <td className="py-2 px-3 text-slate-700">{log.description}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </>
            )}
        </div>
    );
};

