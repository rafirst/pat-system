<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222; max-width: 560px;">
    <p>Yth. {{ $nama }},</p>

    @if ($kind === 'dibuka')
        <p>{{ $periode }} sudah dibuka. Mohon isi penilaian untuk <strong>{{ $sisa }}</strong> {{ $isDirector ? 'Head dan karyawan yang menjadi tanggung jawab Direksi' : 'bawahan' }} melalui sistem.</p>
    @else
        <p>Masih ada <strong>{{ $sisa }}</strong> {{ $isDirector ? 'penilaian Head' : 'penilaian bawahan' }} pada {{ $periode }} yang belum dikirim atau perlu direvisi.</p>
    @endif

    @if ($deadline)
        <p>Batas pengisian: <strong>{{ $deadline }}</strong>.</p>
    @endif

    <p>
        <a href="{{ $url }}" style="display:inline-block;background:#eb0a1e;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;">
            Buka halaman penilaian
        </a>
    </p>

    <p style="color:#666;font-size:12px;">Email ini dikirim otomatis oleh sistem PAT PT Tunas Auto Graha.</p>
</div>
