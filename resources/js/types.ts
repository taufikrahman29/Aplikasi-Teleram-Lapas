export type UserRole = 'super_admin' | 'admin' | 'petugas';

export interface User {
    id: number;
    name: string;
    username: string;
    email: string | null;
    role: UserRole;
    jabatan: string;
    status: 'aktif' | 'nonaktif';
    must_change_password: boolean;
    last_login_at: string | null;
}

export interface DetentionPeriod {
    id?: number;
    jenis_penahanan: 'rutan' | 'rumah' | 'kota' | 'perpanjangan' | 'pembantaran' | 'penangguhan' | 'lainnya';
    tanggal_mulai: string;
    tanggal_selesai: string;
    keterangan?: string;
}

export interface RemissionItem {
    id?: number;
    nomor?: number;
    jenis_remisi: string;
    tahun: number;
    bulan: number;
    hari: number;
    total_hari?: number;
    nomor_sk: string;
    tanggal_sk: string;
    status: 'usulan' | 'disahkan' | 'ditolak';
    duplikat?: boolean;
    dihitung?: boolean;
}

export interface Inmate {
    id: number;
    nama_lengkap: string;
    bin_binti: string | null;
    nama_orang_tua: string | null;
    nomor_register: string;
    tanggal_lahir: string | null;
    agama: string | null;
    kewarganegaraan: string;
    jenis_perkara: string;
    jenis_pidana: string;
    nomor_putusan: string | null;
    tanggal_putusan: string | null;
    tanggal_bht: string | null;
    lama_pidana_tahun: number;
    lama_pidana_bulan: number;
    lama_pidana_hari: number;
    lama_pidana_map_hari: number;
    pidana_denda: string | number;
    subsider_denda_tahun: number;
    subsider_denda_bulan: number;
    subsider_denda_hari: number;
    subsider_denda_dibayar: boolean;
    subsider_up_tahun: number;
    subsider_up_bulan: number;
    subsider_up_hari: number;
    subsider_up_dibayar: boolean;
    subsider_restitusi_tahun: number;
    subsider_restitusi_bulan: number;
    subsider_restitusi_hari: number;
    subsider_restitusi_dibayar: boolean;
    tanggal_awal_penahanan: string | null;
    tanggal_penahanan_akhir: string | null;
    tanggal_mulai_menjalani_putusan: string | null;
    tanggal_pertama_ditahan_golongan: string | null;
    tanggal_eksekusi_ba8: string | null;
    status_penahanan: string;
    mode_penahanan: 'normal' | 'terputus_1' | 'terputus_2';
    catatan: string | null;
    detention_periods?: DetentionPeriod[];
    remissions?: RemissionItem[];
    remissions_count?: number;
    calculations_count?: number;
    updated_at?: string;
}

export interface TimelineNode {
    key: string;
    label: string;
    tanggal: string;
    kategori: string;
    detail: string;
}

export interface CalculationResult {
    bht?: {
        tanggal_bht: string | null;
        status_bht: 'Terverifikasi' | 'Menunggu Verifikasi BHT';
        sumber: string;
    };
    konversi_pidana: {
        tahun: number;
        bulan: number;
        hari: number;
        konversi_tahun_hari: number;
        konversi_bulan_hari: number;
        total_hari: number;
        rumus: string;
    };
    mode_penahanan: {
        mode: string;
        tanggal_acuan: string;
        alasan: string;
        warnings: string[];
    };
    potah: {
        total_hari_kalender_unik: number;
        total_hari_potah: number;
        potah_bulan_hari: { total_hari: number; bulan: number; hari: number; label: string };
        rincian_periode: any[];
        overlap_terdeteksi: boolean;
        hari_pembantaran: number;
        hari_penangguhan: number;
    };
    remisi: {
        items: RemissionItem[];
        total_remisi_disahkan_hari: number;
        total_remisi_disahkan_label: string;
        total_remisi_usulan_hari: number;
        total_remisi_usulan_label: string;
        total_remisi_ditolak_hari: number;
        tanggal_sk_terakhir_disahkan: string | null;
        peringatan_duplikasi: string[];
    };
    teleram_pecahan: {
        tanggal_acuan: string;
        teleram_awal: { tanggal: string; posisi: string; grup: number; kolom: number; baris: number; tahun_kabisat: boolean };
        total_hari_pidana: number;
        total_remisi_disahkan: number;
        sepertiga: FractionDetail;
        seperdua: FractionDetail;
        duapertiga: FractionDetail;
    };
    ekspirasi: {
        tanggal_putusan: string;
        ekspirasi_awal: string;
        potah_hari: number;
        potah_label: string;
        remisi_disahkan_hari: number;
        ekspirasi_akhir: string;
        remisi_langsung_bebas: { langsung_bebas: boolean; tanggal_bebas: string | null; alasan: string | null };
        subsider: {
            denda: SubsiderDetail;
            uang_pengganti: SubsiderDetail;
            restitusi: SubsiderDetail;
            total_hari: number;
        };
        hasil_akhir_dengan_subsider: string;
    };
    kelayakan: {
        tanggal_evaluasi: string;
        status_keseluruhan: string;
        peringatan: string[];
        catatan_hukum: string;
        pb: EligibilityItem;
        cb: EligibilityItem;
        cmb: EligibilityItem;
        checklist_verifikasi: Record<string, boolean>;
    };
    jejak_perhitungan: {
        dasar_aturan: string[];
        langkah: { tahap: string; detail: string }[];
    };
    timeline: TimelineNode[];
    peringatan: string[];
    validasi_berlapis?: {
        status_akurasi: 'VALID' | 'PERLU VERIFIKASI' | 'TIDAK VALID';
        tahap_2_pembanding_lolos: boolean;
        selisih_pembanding: string[];
        alasan_verifikasi: string[];
        dasar_hukum: string[];
        keluaran_matematis: Record<string, string>;
        verifikasi_hukum: {
            status_kelayakan_integrasi: string;
            syarat_substantif_terpenuhi: boolean;
            catatan: string;
        };
    };
}

export interface FractionDetail {
    pecahan: string;
    hari_kotor: number;
    remisi_hari: number;
    sisa_hari: number;
    tanggal: string;
    teleram: { tanggal: string; posisi: string; grup: number; kolom: number; baris: number; tahun_kabisat: boolean };
    rumus: string;
}

export interface SubsiderDetail {
    nama: string;
    tahun: number;
    bulan: number;
    hari: number;
    sudah_dibayar: boolean;
    total_hari: number;
    label: string;
    tanggal_mulai?: string;
    tanggal_selesai?: string;
}

export interface EligibilityItem {
    program: string;
    tanggal_perkiraan: string;
    memenuhi_syarat_waktu: boolean;
    catatan_syarat_waktu: string;
    status: string;
}

export interface CalculationRecord {
    id: number;
    inmate_id: number;
    user_id: number | null;
    version: number;
    metode_perhitungan: string;
    status_verifikasi: 'menunggu_verifikasi' | 'perlu_pemeriksaan' | 'terverifikasi' | 'ditolak';
    verified_by: number | null;
    verified_at: string | null;
    input_snapshot: any;
    remission_snapshot: any;
    result_snapshot: CalculationResult;
    catatan_petugas: string | null;
    created_at: string;
    inmate?: Inmate;
    officer?: { id: number; name: string; jabatan?: string };
    verifier?: { id: number; name: string; jabatan?: string };
}

