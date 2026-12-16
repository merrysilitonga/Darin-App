"use client";

import React, { useState } from "react";
import { motion } from "framer-motion";
import { Eye, EyeOff, Loader2, LogIn, Mail, Lock, AlertCircle, Gem, Calculator } from "lucide-react";

const BACKGROUND_POSTER = "/images/bg-darin.jpg";

interface LoginHeroDarinProps {
  className?: string;
  /** URL tujuan form login, mis. route('login'). */
  action?: string;
  /** Token CSRF Laravel. Jika kosong, diambil dari <meta name="csrf-token">. */
  csrfToken?: string;
  /** Pesan error validasi dari Laravel ($errors->all()). */
  errors?: string[];
  /** Nilai email sebelumnya (old('email')). */
  oldEmail?: string;
  /** Pesan status sesi, mis. setelah reset kata sandi. */
  status?: string;
  /** URL halaman lupa kata sandi. Jika kosong, tautan disembunyikan. */
  forgotPasswordUrl?: string;
  /** URL halaman daftar akun magang. Jika kosong, tautan disembunyikan. */
  registerUrl?: string;
  /** Soal verifikasi penjumlahan dari server, mis. "7 + 5". Kosong = verifikasi nonaktif. */
  soalCaptcha?: string | null;
  /** Video latar opsional (mis. /videos/darin-tambang.mp4). Tanpa ini, gambar lokal yang tampil. */
  videoSrc?: string;
}

export default function LoginHeroDarin({
  className,
  action = "/login",
  csrfToken,
  errors = [],
  oldEmail = "",
  status,
  forgotPasswordUrl,
  registerUrl,
  soalCaptcha,
  videoSrc,
}: LoginHeroDarinProps) {
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);

  const token =
    csrfToken ||
    (typeof document !== "undefined"
      ? document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || ""
      : "");

  return (
    <>
      <section className={"relative min-h-screen w-full overflow-hidden font-sans bg-[#0B0F17] " + (className || "")}>
        {/* Background: video lokal jika ada, selain itu pakai gambar lokal */}
        {videoSrc ? (
          <video
            autoPlay
            muted
            loop
            playsInline
            poster={BACKGROUND_POSTER}
            className="absolute inset-0 w-full h-full object-cover z-0"
          >
            <source src={videoSrc} type="video/mp4" />
          </video>
        ) : (
          <img
            src={BACKGROUND_POSTER}
            alt=""
            className="absolute inset-0 w-full h-full object-cover z-0"
          />
        )}

        {/* Overlay for readability — gradasi basalt ke emas mineral */}
        <div className="absolute inset-0 bg-gradient-to-br from-[#0B0F17]/90 via-[#0F172A]/75 to-[#451a03]/60 z-0" />
        <div className="absolute -top-40 -right-40 w-[600px] h-[600px] rounded-full bg-[#F59E0B]/15 blur-[120px] z-0" />

        {/* Garis kontur topografi */}
        <svg
          className="absolute inset-0 w-full h-full z-0 opacity-[0.12] pointer-events-none"
          viewBox="0 0 1440 900"
          preserveAspectRatio="xMidYMid slice"
          fill="none"
          aria-hidden="true"
        >
          {[0, 1, 2, 3, 4, 5, 6, 7].map((i: number) => (
            <ellipse
              key={i}
              cx="1150"
              cy="760"
              rx={140 + i * 95}
              ry={80 + i * 60}
              transform={"rotate(-12 1150 760)"}
              stroke="#F59E0B"
              strokeWidth="1"
            />
          ))}
          {[0, 1, 2, 3, 4].map((i: number) => (
            <ellipse
              key={"b" + i}
              cx="180"
              cy="120"
              rx={90 + i * 80}
              ry={50 + i * 45}
              transform={"rotate(18 180 120)"}
              stroke="#D97706"
              strokeWidth="1"
            />
          ))}
        </svg>

        {/* Navbar */}
        <div className="absolute top-8 left-0 w-full flex justify-center px-5 md:px-[60px] z-[100]">
          <nav className="flex items-center justify-between w-full max-w-[1200px] p-2 pl-8 bg-white/5 backdrop-blur-xl border border-white/10 rounded-full shadow-[0_8px_32px_rgba(0,0,0,0.3)]">
            {/* Logo */}
            <div className="flex items-center gap-2 group cursor-default">
              <Gem size={18} className="text-[#F59E0B]" />
              <span className="text-white text-[17px] font-extrabold tracking-[0.18em]">DARIN</span>
            </div>

            {/* Right Nav */}
            <div className="flex items-center gap-6">
              <span className="hidden sm:block text-white/70 text-[13px] font-medium">
                Kementerian Energi dan Sumber Daya Mineral
              </span>
              <span className="bg-white/10 text-white px-5 py-2 rounded-full text-[13px] font-bold border border-white/10 whitespace-nowrap">
                Portal Magang
              </span>
            </div>
          </nav>
        </div>

        {/* Hero Content */}
        <main className="relative z-10 flex flex-col lg:flex-row items-center justify-center min-h-screen px-5 md:px-[60px] pt-[144px] pb-20 gap-10 lg:gap-20">

          {/* Left Column */}
          <div className="flex-1 max-w-[580px] mt-10 lg:mt-0">
            {/* Badge */}
            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.6, delay: 0.05, ease: [0.25, 0.1, 0.25, 1] as const }}
              className="inline-flex items-center gap-2 px-4 py-1.5 mb-6 rounded-full bg-[#F59E0B]/10 border border-[#F59E0B]/30 text-[#FBBF24] text-[12px] font-semibold tracking-wide"
            >
              <span className="w-1.5 h-1.5 rounded-full bg-[#F59E0B]" />
              Kementerian ESDM • Portal Magang
            </motion.div>

            {/* Heading */}
            <motion.h1
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.6, delay: 0.1, ease: [0.25, 0.1, 0.25, 1] as const }}
              className="text-white text-[42px] md:text-[56px] font-extrabold leading-[1.05] tracking-[-0.02em] mb-8"
            >
              Portal Absensi<br />
              Magang <span className="bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#B45309] bg-clip-text text-transparent">DARIN</span>
            </motion.h1>

            {/* Login Form */}
            <motion.form
              method="POST"
              action={action}
              onSubmit={() => setLoading(true)}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.6, delay: 0.3, ease: [0.25, 0.1, 0.25, 1] as const }}
              className="w-full max-w-[460px] text-left p-5 md:p-6 rounded-[24px] bg-white/[0.06] backdrop-blur-xl border border-white/15 shadow-[0_20px_60px_rgba(0,0,0,0.35)] mx-auto lg:mx-0"
            >
              <input type="hidden" name="_token" value={token} />

              {status && (
                <div className="mb-4 px-4 py-3 rounded-2xl bg-emerald-500/10 border border-emerald-400/30 text-emerald-200 text-[13px]">
                  {status}
                </div>
              )}

              {errors.length > 0 && (
                <div role="alert" className="mb-4 px-4 py-3 rounded-2xl bg-red-500/10 border border-red-400/30 text-red-200 text-[13px] flex gap-2.5">
                  <AlertCircle size={16} className="shrink-0 mt-0.5" />
                  <ul className="space-y-0.5">
                    {errors.map((message: string, i: number) => (
                      <li key={i}>{message}</li>
                    ))}
                  </ul>
                </div>
              )}

              <label htmlFor="email" className="block text-white/80 text-[13px] font-semibold mb-2">
                Email
              </label>
              <div className="relative mb-4">
                <Mail size={16} className="absolute left-4 top-1/2 -translate-y-1/2 z-10 text-white/60 pointer-events-none" />
                <input
                  id="email"
                  name="email"
                  type="email"
                  autoComplete="email"
                  required
                  autoFocus
                  defaultValue={oldEmail}
                  placeholder="nama@esdm.go.id"
                  className="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-black/30 border border-white/15 text-white autofill:shadow-[inset_0_0_0_1000px_#161b26] autofill:[-webkit-text-fill-color:#ffffff] caret-white text-[16px] md:text-[14px] placeholder:text-white/35 outline-none transition-all duration-200 focus:border-[#F59E0B]/70 focus:ring-4 focus:ring-[#F59E0B]/15"
                />
              </div>

              <label htmlFor="password" className="block text-white/80 text-[13px] font-semibold mb-2">
                Kata Sandi
              </label>
              <div className="relative mb-4">
                <Lock size={16} className="absolute left-4 top-1/2 -translate-y-1/2 z-10 text-white/60 pointer-events-none" />
                <input
                  id="password"
                  name="password"
                  type={showPassword ? "text" : "password"}
                  autoComplete="current-password"
                  required
                  placeholder="Masukkan kata sandi"
                  className="w-full pl-11 pr-12 py-3.5 rounded-2xl bg-black/30 border border-white/15 text-white autofill:shadow-[inset_0_0_0_1000px_#161b26] autofill:[-webkit-text-fill-color:#ffffff] caret-white text-[16px] md:text-[14px] placeholder:text-white/35 outline-none transition-all duration-200 focus:border-[#F59E0B]/70 focus:ring-4 focus:ring-[#F59E0B]/15"
                />
                <button
                  type="button"
                  onClick={() => setShowPassword((v: boolean) => !v)}
                  aria-label={showPassword ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"}
                  className="absolute right-3 top-1/2 -translate-y-1/2 z-10 w-8 h-8 rounded-full flex items-center justify-center text-white/70 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                >
                  {showPassword ? <Eye size={16} /> : <EyeOff size={16} />}
                </button>
              </div>

              <div className="flex items-center justify-between mb-6">
                <label className="flex items-center gap-2 text-white/70 text-[13px] cursor-pointer select-none">
                  <input
                    type="checkbox"
                    name="remember"
                    className="w-4 h-4 rounded border-white/30 bg-black/30 accent-[#F59E0B] cursor-pointer"
                  />
                  Ingat saya
                </label>
                {forgotPasswordUrl && (
                  <a href={forgotPasswordUrl} className="text-[#FBBF24] text-[13px] font-medium hover:text-[#F59E0B] transition-colors">
                    Lupa kata sandi?
                  </a>
                )}
              </div>

              {soalCaptcha && (
                <>
                  <label htmlFor="captcha_jawaban" className="block text-white/80 text-[13px] font-semibold mb-2">
                    Verifikasi keamanan
                  </label>
                  <div className="flex items-center gap-3 mb-6">
                    <div className="shrink-0 px-4 py-3.5 rounded-2xl bg-[#F59E0B]/10 border border-[#F59E0B]/30 text-[#FBBF24] text-[16px] font-bold tracking-wide whitespace-nowrap">
                      {soalCaptcha} = ?
                    </div>
                    <div className="relative flex-1">
                      <Calculator size={16} className="absolute left-4 top-1/2 -translate-y-1/2 z-10 text-white/60 pointer-events-none" />
                      <input
                        id="captcha_jawaban"
                        name="captcha_jawaban"
                        type="text"
                        inputMode="numeric"
                        pattern="[0-9]*"
                        maxLength={3}
                        autoComplete="off"
                        required
                        placeholder="Jawaban"
                        className="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-black/30 border border-white/15 text-white autofill:shadow-[inset_0_0_0_1000px_#161b26] autofill:[-webkit-text-fill-color:#ffffff] caret-white text-[16px] md:text-[14px] placeholder:text-white/35 outline-none transition-all duration-200 focus:border-[#F59E0B]/70 focus:ring-4 focus:ring-[#F59E0B]/15"
                      />
                    </div>
                  </div>
                </>
              )}

              <button
                type="submit"
                disabled={loading}
                className="group relative w-full flex items-center justify-center gap-3 bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-[#0B0F17] pl-7 pr-6 py-4 rounded-full text-[15px] font-bold transition-all duration-300 cursor-pointer shadow-[0_10px_30px_-10px_rgba(245,158,11,0.5)] hover:shadow-[0_15px_40px_-10px_rgba(245,158,11,0.6)] hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-70 disabled:cursor-wait disabled:hover:translate-y-0"
              >
                <span className="relative z-10">{loading ? "Memproses..." : "Masuk"}</span>
                <div className="w-8 h-8 bg-black/15 backdrop-blur-md rounded-full flex items-center justify-center transition-transform duration-300 group-hover:rotate-12">
                  {loading ? <Loader2 size={16} className="animate-spin" /> : <LogIn size={16} />}
                </div>
                <div className="absolute inset-0 rounded-full bg-white opacity-0 group-hover:opacity-10 transition-opacity duration-300" />
              </button>

              {registerUrl && (
                <p className="mt-5 text-center text-white/60 text-[13px]">
                  Belum punya akun magang?{" "}
                  <a href={registerUrl} className="text-[#FBBF24] font-semibold hover:text-[#F59E0B] transition-colors">
                    Daftar di sini
                  </a>
                </p>
              )}
            </motion.form>
          </div>

        </main>

        <style>{"@media (max-width: 1024px) { main { flex-direction: column; text-align: center; padding-top: 120px; } h1 { font-size: 48px; } p { margin-left: auto; margin-right: auto; } }"}</style>
      </section>
    </>
  );
}