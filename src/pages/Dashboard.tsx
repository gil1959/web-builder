import React, { useState } from 'react';
import {
  Plus,
  ExternalLink,
  Copy,
  Terminal,
  Smartphone,
  Download,
  Globe,
  CheckCircle2,
  Search,
  FolderKanban,
} from 'lucide-react';
import { Project, User, Plan } from '../types';
import { StatusBadge } from '../components/StatusBadge';
import { Modal } from '../components/Modal';
import { ProjectExportService } from '../services/projectExport';

interface DashboardProps {
  user: User;
  projects: Project[];
  onOpenWorkspace: (project: Project, initialTab?: string) => void;
  onCreateProject: (name: string, subdomain?: string, appType?: string) => Project;
  onNavigateBilling: () => void;
  plans: Plan[];
}

export const Dashboard: React.FC<DashboardProps> = ({
  user,
  projects,
  onOpenWorkspace,
  onCreateProject,
  onNavigateBilling,
}) => {
  const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
  const [newProjectName, setNewProjectName] = useState('');
  const [newSubdomain, setNewSubdomain] = useState('');
  const [selectedTemplate, setSelectedTemplate] = useState('Kasir Retail POS');
  const [searchQuery, setSearchQuery] = useState('');
  const [copyFeedback, setCopyFeedback] = useState<string | null>(null);

  const templates = [
    {
      title: 'Kasir Retail POS',
      desc: 'Katalog barang, keranjang transaksi kasir, kalkulasi otomatis, dan cetak nota.',
    },
    {
      title: 'Manajemen Inventaris Gudang',
      desc: 'Pelacakan stok barang masuk keluar, nomor SKU, dan peringatan batas minimum persediaan.',
    },
    {
      title: 'Sistem Reservasi Restoran',
      desc: 'Menu digital interaktif, pemilihan meja makan, serta pemesanan pesanan pelanggan.',
    },
    {
      title: 'Dasbor Penjualan dan CRM UMKM',
      desc: 'Pencatatan data prospek pelanggan, riwayat pembelian, dan grafik analitik berkala.',
    },
  ];

  const handleNameChange = (val: string) => {
    setNewProjectName(val);
    const generated = val.toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 20);
    setNewSubdomain(generated);
  };

  const handleCreateSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!newProjectName.trim()) return;

    const project = onCreateProject(newProjectName.trim(), newSubdomain.trim(), selectedTemplate);
    setIsCreateModalOpen(false);
    setNewProjectName('');
    setNewSubdomain('');
    onOpenWorkspace(project);
  };

  const handleCopyUrl = (url: string) => {
    navigator.clipboard.writeText(url);
    setCopyFeedback(url);
    setTimeout(() => setCopyFeedback(null), 2000);
  };

  const filteredProjects = projects.filter(
    (p) =>
      p.name.toLowerCase().includes(searchQuery.toLowerCase()) ||
      p.subdomain.toLowerCase().includes(searchQuery.toLowerCase())
  );

  return (
    <div className="space-y-6">
      {/* Baris Atas : Pencarian dan Tombol Tambah Proyek */}
      <div className="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
        <div className="relative w-full sm:w-96">
          <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            type="text"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder="Cari nama aplikasi atau subdomain..."
            className="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-button text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-blue-600 shadow-sm"
          />
        </div>

        <button
          onClick={() => setIsCreateModalOpen(true)}
          className="px-5 py-2.5 bg-honk-blue hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider rounded-button shadow-soft flex items-center justify-center space-x-2 transition"
        >
          <Plus className="w-4 h-4 stroke-[2.5]" />
          <span>Buat Aplikasi Baru</span>
        </button>
      </div>

      {/* Grid Kartu Proyek Pengguna */}
      {filteredProjects.length === 0 ? (
        <div className="bg-white rounded-panel p-12 text-center border border-slate-200 space-y-3">
          <FolderKanban className="w-12 h-12 text-slate-300 mx-auto" />
          <h3 className="font-bold text-slate-800 text-sm">Belum Ada Proyek yang Sesuai</h3>
          <p className="text-xs text-slate-500 max-w-sm mx-auto">
            Mulailah membuat aplikasi pertama Anda dengan menekan tombol Buat Aplikasi Baru di atas.
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {filteredProjects.map((project) => {
            const previewUrl = `https://${project.subdomain}.vibecoder.my.id`;
            return (
              <div
                key={project.id}
                className="bg-white rounded-panel p-6 border border-slate-200 shadow-sm hover:shadow-elevated transition flex flex-col justify-between group"
              >
                <div>
                  <div className="flex items-center justify-between gap-2 mb-3">
                    <StatusBadge status={project.status} size="sm" />
                    <span className="text-[11px] text-slate-600 font-semibold bg-slate-100 px-2.5 py-0.5 rounded-button">
                      {project.app_type}
                    </span>
                  </div>

                  <h3 className="text-base font-extrabold text-slate-900 tracking-tight group-hover:text-blue-600 transition">
                    {project.name}
                  </h3>

                  <div className="mt-3 bg-slate-50 p-2.5 rounded-button border border-slate-200 flex items-center justify-between text-xs text-slate-700">
                    <span className="font-mono text-[11px] truncate">{project.subdomain}.vibecoder.my.id</span>
                    <button
                      onClick={() => handleCopyUrl(previewUrl)}
                      className="p-1 text-slate-400 hover:text-slate-700 hover:bg-slate-200 rounded-button transition"
                      title="Salin tautan subdomain"
                    >
                      {copyFeedback === previewUrl ? (
                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                      ) : (
                        <Copy className="w-3.5 h-3.5" />
                      )}
                    </button>
                  </div>

                  <div className="mt-3 flex items-center space-x-2 text-xs">
                    <Globe className="w-3.5 h-3.5 text-slate-400 flex-shrink-0" />
                    {project.custom_domain ? (
                      <span className="text-emerald-700 font-semibold truncate">
                        Domain Kustom : {project.custom_domain}
                      </span>
                    ) : (
                      <span className="text-slate-400">Domain kustom belum dipasang</span>
                    )}
                  </div>

                  <div className="mt-2 flex items-center space-x-2 text-xs">
                    <Smartphone className="w-3.5 h-3.5 text-slate-400 flex-shrink-0" />
                    {project.apk_file_path ? (
                      <span className="text-emerald-700 font-semibold">Paket Android APK siap unduh</span>
                    ) : (
                      <span className="text-slate-400">Kompilasi Android belum dijalankan</span>
                    )}
                  </div>
                </div>

                <div className="mt-6 pt-4 border-t border-slate-100 space-y-2">
                  <button
                    onClick={() => onOpenWorkspace(project)}
                    className="w-full py-2 bg-honk-blue text-white hover:bg-blue-700 font-bold text-xs rounded-button shadow-soft flex items-center justify-center space-x-1.5 transition"
                  >
                    <Terminal className="w-3.5 h-3.5" />
                    <span>Buka Studio Builder</span>
                  </button>

                  <div className="grid grid-cols-2 gap-2">
                    <button
                      onClick={() => onOpenWorkspace(project, 'android')}
                      className="py-1.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-button flex items-center justify-center space-x-1 transition"
                    >
                      <Smartphone className="w-3 h-3 text-slate-600" />
                      <span>Kompilasi APK</span>
                    </button>

                    <button
                      onClick={() => ProjectExportService.exportProjectZip(project)}
                      className="py-1.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-button flex items-center justify-center space-x-1 transition"
                    >
                      <Download className="w-3 h-3 text-slate-600" />
                      <span>Ekspor ZIP</span>
                    </button>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* Modal Buat Aplikasi Baru */}
      <Modal
        isOpen={isCreateModalOpen}
        onClose={() => setIsCreateModalOpen(false)}
        title="Inisialisasi Proyek Aplikasi Baru"
      >
        <form onSubmit={handleCreateSubmit} className="space-y-4">
          <div>
            <label className="block text-xs font-bold text-slate-800 mb-1">
              Nama Aplikasi Perangkat Lunak
            </label>
            <input
              type="text"
              required
              value={newProjectName}
              onChange={(e) => handleNameChange(e.target.value)}
              placeholder="Contoh : Kasir Toko Sembako Makmur"
              className="w-full px-3 py-2 border border-slate-200 rounded-button text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-blue-600"
            />
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-800 mb-1">
              Alamat Subdomain Wildcard
            </label>
            <div className="flex items-center">
              <input
                type="text"
                required
                value={newSubdomain}
                onChange={(e) => setNewSubdomain(e.target.value.toLowerCase().replace(/[^a-z0-9]/g, ''))}
                placeholder="kasirtoko"
                className="w-full px-3 py-2 border border-slate-200 rounded-l-button text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-blue-600 font-mono"
              />
              <span className="bg-slate-100 border border-l-0 border-slate-200 px-3 py-2 text-xs text-slate-600 rounded-r-button font-mono">
                .vibecoder.my.id
              </span>
            </div>
            <p className="text-[11px] text-slate-500 mt-1">
              Subdomain akan otomatis aktif menggunakan sertifikat SSL resmi seketika.
            </p>
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-800 mb-1">
              Pilihan Pola Desain dan Template Awal
            </label>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-1">
              {templates.map((tpl) => (
                <div
                  key={tpl.title}
                  onClick={() => setSelectedTemplate(tpl.title)}
                  className={`p-3 rounded-button cursor-pointer text-left transition border ${
                    selectedTemplate === tpl.title
                      ? 'bg-blue-50 border-blue-600 text-blue-900'
                      : 'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-700'
                  }`}
                >
                  <p className="font-bold text-xs">{tpl.title}</p>
                  <p className="text-[11px] text-slate-500 mt-1 leading-normal">{tpl.desc}</p>
                </div>
              ))}
            </div>
          </div>

          <div className="pt-4 border-t border-slate-100 flex items-center justify-end space-x-2">
            <button
              type="button"
              onClick={() => setIsCreateModalOpen(false)}
              className="px-4 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold rounded-button transition"
            >
              Batal
            </button>
            <button
              type="submit"
              className="px-5 py-2 bg-honk-blue text-white hover:bg-blue-700 text-xs font-bold rounded-button shadow-soft transition flex items-center space-x-1.5"
            >
              <span>Luncurkan Aplikasi</span>
            </button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
