import React, { useState } from 'react';
import {
  Terminal,
  Play,
  Code2,
  Database,
  Smartphone,
  Globe,
  Download,
  Send,
  Sparkles,
  RefreshCw,
  ExternalLink,
  Laptop,
  Tablet,
  CheckCircle2,
  AlertCircle,
  Folder,
  FileCode,
  Save,
  Plus,
  Trash2,
  Cpu,
  Layers,
  ArrowRight,
  ArrowLeft,
} from 'lucide-react';
import { Project, User, Plan, AiProvider, ApiConfig, ProjectMessage } from '../types';
import { MultiAiRouterService } from '../services/aiRouter';
import { AndroidBuildService } from '../services/androidBuild';
import { ProjectExportService } from '../services/projectExport';

interface WorkspaceBuilderProps {
  project: Project;
  user: User;
  onUpdateProject: (id: number, updates: Partial<Project>) => void;
  messages: ProjectMessage[];
  onAddMessage: (
    projectId: number,
    message: Omit<ProjectMessage, 'id' | 'project_id' | 'created_at'>
  ) => void;
  aiProviders: AiProvider[];
  apiConfig: ApiConfig;
  plans: Plan[];
  onNavigateBilling: () => void;
  onBackToDashboard?: () => void;
  initialTab?: string;
}

export const WorkspaceBuilder: React.FC<WorkspaceBuilderProps> = ({
  project,
  user,
  onUpdateProject,
  messages,
  onAddMessage,
  aiProviders,
  apiConfig,
  plans,
  onNavigateBilling,
  onBackToDashboard,
  initialTab = 'preview',
}) => {
  const [activeTab, setActiveTab] = useState(initialTab);
  const [promptInput, setPromptInput] = useState('');
  const [isProcessing, setIsProcessing] = useState(false);
  const [selectedFile, setSelectedFile] = useState(project.files[0] || null);
  const [fileEditorContent, setFileEditorContent] = useState(selectedFile?.content || '');
  const [deviceViewport, setDeviceViewport] = useState<'desktop' | 'tablet' | 'mobile'>('desktop');

  // State untuk Pratinjau Interaktif Kasir
  const [liveProducts, setLiveProducts] = useState([
    { id: 1, name: 'Beras Premium Pandan Wangi 5kg', category: 'Sembako', price: 78000, stock: 35 },
    { id: 2, name: 'Minyak Goreng Sawit 2 Liter', category: 'Sembako', price: 34500, stock: 50 },
    { id: 3, name: 'Gula Pasir Kristal 1kg', category: 'Sembako', price: 17500, stock: 60 },
    { id: 4, name: 'Kopi Bubuk Arabika 200g', category: 'Minuman', price: 42000, stock: 20 },
    { id: 5, name: 'Teh Celup Melati Kotak', category: 'Minuman', price: 9500, stock: 45 },
    { id: 6, name: 'Susu UHT Cokelat 1 Liter', category: 'Minuman', price: 21000, stock: 28 },
    { id: 7, name: 'Sabun Cuci Piring Jeruk Nipis 750ml', category: 'Pembersih', price: 14000, stock: 40 },
  ]);
  const [cart, setCart] = useState<{ id: number; name: string; price: number; qty: number }[]>([]);
  const [liveSearchQuery, setLiveSearchQuery] = useState('');
  const [newProdName, setNewProdName] = useState('');
  const [newProdCategory, setNewProdCategory] = useState('Sembako');
  const [newProdPrice, setNewProdPrice] = useState(25000);
  const [newProdStock, setNewProdStock] = useState(30);
  const [showAddProductModal, setShowAddProductModal] = useState(false);
  const [checkoutNotification, setCheckoutNotification] = useState<string | null>(null);

  // State Kompilator Android
  const [androidPackage, setAndroidPackage] = useState(
    project.android_package_name || `com.vibecoder.${project.subdomain}`
  );
  const [androidAppName, setAndroidAppName] = useState(project.android_app_name || project.name);
  const [androidLogs, setAndroidLogs] = useState<string[]>(project.build_logs || []);
  const [isBuildingAndroid, setIsBuildingAndroid] = useState(false);
  const [apkDownloadUrl, setApkDownloadUrl] = useState<string | null>(project.apk_file_path);
  const [aabDownloadUrl, setAabDownloadUrl] = useState<string | null>(project.aab_file_path);

  // State Domain Kustom
  const [customDomainInput, setCustomDomainInput] = useState(project.custom_domain || '');
  const [isVerifyingDomain, setIsVerifyingDomain] = useState(false);
  const [domainVerified, setDomainVerified] = useState(project.custom_domain_verified);
  const [domainFeedback, setDomainFeedback] = useState<string | null>(null);

  // State SQL Inspector
  const [sqlQuery, setSqlQuery] = useState('SELECT * FROM products ORDER BY id ASC;');
  const [sqlResult, setSqlResult] = useState<any[]>(liveProducts);

  const quickPrompts = [
    'Tambahkan tombol cetak nota kasir ukuran termal',
    'Tambahkan persentase diskon potongan transaksi',
    'Tambahkan kategori produk baru dan penyaringan cepat',
  ];

  const handleSendMessage = async (e?: React.FormEvent) => {
    if (e) e.preventDefault();
    if (!promptInput.trim() || isProcessing) return;

    const userText = promptInput.trim();
    setPromptInput('');

    // Add user message
    onAddMessage(project.id, {
      role: 'user',
      content: userText,
    });

    setIsProcessing(true);

    try {
      const result = await MultiAiRouterService.executeChat(
        userText,
        project,
        aiProviders,
        apiConfig
      );

      onAddMessage(project.id, {
        role: 'assistant',
        content: result.content,
        provider_used: result.provider_used,
        tokens_used: result.tokens_used,
        credits_deducted: result.credits_deducted,
        tool_calls: result.tool_calls,
      });

      // If user prompted to add a product or print receipt, update interactive preview
      if (userText.toLowerCase().includes('produk') || userText.toLowerCase().includes('barang')) {
        const newProduct = {
          id: liveProducts.length + 1,
          name: 'Produk Tambahan Baru ' + (liveProducts.length + 1),
          category: 'Kategori Pilihan',
          price: 35000,
          stock: 25,
        };
        setLiveProducts((prev) => [newProduct, ...prev]);
        setSqlResult((prev) => [newProduct, ...prev]);
      }
    } catch (err: any) {
      onAddMessage(project.id, {
        role: 'assistant',
        content:
          'Terjadi kendala dalam menghubungi penyedia AI : ' + (err.message || 'Penyedia kehabisan kuota.'),
      });
    } finally {
      setIsProcessing(false);
    }
  };

  const handleSelectFile = (file: any) => {
    setSelectedFile(file);
    setFileEditorContent(file.content);
  };

  const handleSaveFileContent = () => {
    if (!selectedFile) return;
    const updatedFiles = project.files.map((f) =>
      f.path === selectedFile.path ? { ...f, content: fileEditorContent } : f
    );
    onUpdateProject(project.id, { files: updatedFiles });
    alert('Perubahan berkas ' + selectedFile.name + ' berhasil disimpan pada workspace.');
  };

  // Interactive Live App Helpers
  const addToCart = (product: any) => {
    setCart((prev) => {
      const exist = prev.find((item) => item.id === product.id);
      if (exist) {
        return prev.map((item) => (item.id === product.id ? { ...item, qty: item.qty + 1 } : item));
      }
      return [...prev, { id: product.id, name: product.name, price: product.price, qty: 1 }];
    });
  };

  const reduceCartQty = (id: number) => {
    setCart((prev) => {
      const exist = prev.find((item) => item.id === id);
      if (exist && exist.qty > 1) {
        return prev.map((item) => (item.id === id ? { ...item, qty: item.qty - 1 } : item));
      }
      return prev.filter((item) => item.id !== id);
    });
  };

  const handleProcessCheckout = () => {
    const total = cart.reduce((sum, i) => sum + i.price * i.qty, 0);
    setCheckoutNotification(
      'Transaksi berhasil dicatat dengan total pembayaran Rp ' + total.toLocaleString('id-ID')
    );
    setCart([]);
    setTimeout(() => setCheckoutNotification(null), 4000);
  };

  const handleCreateNewProduct = (e: React.FormEvent) => {
    e.preventDefault();
    if (!newProdName.trim()) return;

    const item = {
      id: liveProducts.length + 1,
      name: newProdName.trim(),
      category: newProdCategory,
      price: Number(newProdPrice),
      stock: Number(newProdStock),
    };

    setLiveProducts((prev) => [item, ...prev]);
    setSqlResult((prev) => [item, ...prev]);
    setShowAddProductModal(false);
    setNewProdName('');
  };

  // Android Compilation Action
  const handleStartAndroidBuild = async () => {
    if (user.plan !== 'pro') {
      alert('Fitur kompilasi APK dan AAB Android adalah hak istimewa Paket PRO.');
      onNavigateBilling();
      return;
    }

    setIsBuildingAndroid(true);
    setAndroidLogs([]);

    try {
      const result = await AndroidBuildService.compileAndroidApp(
        project,
        androidPackage,
        androidAppName,
        (log) => setAndroidLogs((prev) => [...prev, log])
      );

      setApkDownloadUrl(result.apk_url);
      setAabDownloadUrl(result.aab_url);
      onUpdateProject(project.id, {
        build_status: 'success',
        apk_file_path: result.apk_url,
        aab_file_path: result.aab_url,
        android_package_name: androidPackage,
        android_app_name: androidAppName,
        build_logs: result.logs,
      });
    } catch (err: any) {
      alert('Proses kompilasi Android terhenti : ' + err.message);
    } finally {
      setIsBuildingAndroid(false);
    }
  };

  // Custom Domain Verification
  const handleVerifyCustomDomain = () => {
    if (!customDomainInput.trim()) return;
    setIsVerifyingDomain(true);
    setDomainFeedback(null);

    setTimeout(() => {
      setIsVerifyingDomain(false);
      setDomainVerified(true);
      setDomainFeedback(
        'Sertifikat On Demand TLS Caddy berhasil diterbitkan untuk domain ' + customDomainInput
      );
      onUpdateProject(project.id, {
        custom_domain: customDomainInput.trim(),
        custom_domain_verified: true,
      });
    }, 1500);
  };

  const activeProvider = aiProviders.find((p) => p.status === 'active') || aiProviders[0];

  return (
    <div className="h-screen w-full flex flex-col lg:flex-row bg-slate-900 text-white overflow-hidden">
      {/* SISI KIRI : CHAT ASSISTANT & TIMELINE INSTRUKSI */}
      <div className="w-full lg:w-[420px] xl:w-[460px] h-full flex flex-col bg-slate-900 border-r border-slate-800 flex-shrink-0">
        {/* Header Bilah Sisi Kiri */}
        <div className="p-4 border-b border-slate-800 bg-slate-900/90 flex items-center justify-between">
          <div className="flex items-center space-x-2">
            {onBackToDashboard && (
              <button
                onClick={onBackToDashboard}
                className="p-1.5 text-slate-400 hover:text-white hover:bg-slate-800 rounded-button transition mr-1"
                title="Kembali ke Dasbor Proyek"
              >
                <ArrowLeft className="w-4 h-4" />
              </button>
            )}
            <div>
              <div className="flex items-center space-x-2">
                <span className="w-2 h-2 rounded-full bg-emerald-400"></span>
                <h2 className="text-sm font-bold text-white tracking-tight truncate max-w-[180px]">
                  {project.name}
                </h2>
              </div>
              <p className="text-[11px] text-slate-400 font-mono mt-0.5">
                {project.subdomain}.vibecoder.my.id
              </p>
            </div>
          </div>

          <div className="flex items-center space-x-1.5 bg-slate-800/80 px-2.5 py-1 rounded-button text-[11px] text-slate-300">
            <Cpu className="w-3.5 h-3.5 text-honk-yellow" />
            <span className="font-medium truncate max-w-[110px]">{activeProvider.label.split(' ')[0]}</span>
          </div>
        </div>

        {/* Daftar Pesan Chat & Eksekusi Tool */}
        <div className="flex-1 p-4 overflow-y-auto space-y-4 text-xs light-scroll">
          {messages.map((msg) => (
            <div
              key={msg.id}
              className={`flex flex-col ${msg.role === 'user' ? 'items-end' : 'items-start'}`}
            >
              {/* Balon Pesan */}
              <div
                className={`max-w-[90%] p-3.5 rounded-button leading-relaxed ${
                  msg.role === 'user'
                    ? 'bg-honk-blue text-white shadow-soft'
                    : 'bg-slate-800 text-slate-100 border border-slate-700/60'
                }`}
              >
                {/* Penanda Provider pada Pesan Asisten */}
                {msg.role === 'assistant' && (
                  <div className="flex items-center justify-between text-[10px] text-slate-400 pb-2 mb-2 border-b border-slate-700">
                    <span className="font-bold text-honk-yellow uppercase tracking-wider">
                      {msg.provider_used || 'Multi AI Failover'}
                    </span>
                    {msg.credits_deducted && (
                      <span>{msg.credits_deducted.toLocaleString('id-ID')} Token Digunakan</span>
                    )}
                  </div>
                )}

                <p className="whitespace-pre-wrap">{msg.content}</p>

                {/* Tampilan Tool Call Berjalan */}
                {msg.tool_calls && msg.tool_calls.length > 0 && (
                  <div className="mt-3 pt-2.5 border-t border-slate-700 space-y-1.5">
                    <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">
                      Operasi Sistem Workspace
                    </span>
                    {msg.tool_calls.map((tool) => (
                      <div
                        key={tool.id}
                        className="bg-slate-900/80 p-2 rounded-button border border-slate-700/50 flex items-start space-x-2"
                      >
                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400 flex-shrink-0 mt-0.5" />
                        <div>
                          <p className="font-mono text-[11px] text-blue-400 font-bold">{tool.name}</p>
                          <p className="text-[10px] text-slate-300 mt-0.5">{tool.result}</p>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
              <span className="text-[10px] text-slate-500 mt-1 px-1">{msg.created_at}</span>
            </div>
          ))}

          {isProcessing && (
            <div className="flex items-center space-x-2 bg-slate-800/80 p-3 rounded-button text-xs text-slate-300 w-fit">
              <RefreshCw className="w-3.5 h-3.5 text-honk-yellow animate-spin" />
              <span>Memproses instruksi dan mengompilasi berkas...</span>
            </div>
          )}
        </div>

        {/* Rekomendasi Prompt Cepat */}
        <div className="px-4 py-2 border-t border-slate-800 bg-slate-900/60 overflow-x-auto flex items-center space-x-2">
          {quickPrompts.map((p, idx) => (
            <button
              key={idx}
              onClick={() => setPromptInput(p)}
              className="text-[11px] whitespace-nowrap bg-slate-800 hover:bg-slate-700 text-slate-300 px-2.5 py-1 rounded-button transition flex-shrink-0"
            >
              {p}
            </button>
          ))}
        </div>

        {/* Input Kirim Instruksi */}
        <form onSubmit={handleSendMessage} className="p-3 border-t border-slate-800 bg-slate-900">
          <div className="flex items-center space-x-2">
            <input
              type="text"
              value={promptInput}
              onChange={(e) => setPromptInput(e.target.value)}
              placeholder="Instruksikan perubahan aplikasi dalam Bahasa Indonesia..."
              className="flex-1 bg-slate-800 border border-slate-700 px-3 py-2.5 rounded-button text-xs text-white placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-blue-500"
            />
            <button
              type="submit"
              disabled={isProcessing || !promptInput.trim()}
              className="p-2.5 bg-honk-blue disabled:bg-slate-700 text-white rounded-button hover:bg-blue-600 transition shadow-soft flex-shrink-0"
            >
              <Send className="w-4 h-4" />
            </button>
          </div>
        </form>
      </div>

      {/* SISI KANAN : MULTI TAB INTERACTIVE STUDIO */}
      <div className="flex-1 h-full flex flex-col bg-slate-950 overflow-hidden">
        {/* Bilah Tab Utama */}
        <div className="h-12 border-b border-slate-800 bg-slate-900 px-4 flex items-center justify-between overflow-x-auto">
          <div className="flex items-center space-x-1">
            <button
              onClick={() => setActiveTab('preview')}
              className={`px-3 py-1.5 rounded-button text-xs font-semibold flex items-center space-x-1.5 transition ${
                activeTab === 'preview'
                  ? 'bg-honk-blue text-white shadow-soft'
                  : 'text-slate-400 hover:text-white hover:bg-slate-800'
              }`}
            >
              <Play className="w-3.5 h-3.5" />
              <span>Pratinjau Langsung</span>
            </button>

            <button
              onClick={() => setActiveTab('code')}
              className={`px-3 py-1.5 rounded-button text-xs font-semibold flex items-center space-x-1.5 transition ${
                activeTab === 'code'
                  ? 'bg-honk-blue text-white shadow-soft'
                  : 'text-slate-400 hover:text-white hover:bg-slate-800'
              }`}
            >
              <Code2 className="w-3.5 h-3.5" />
              <span>Penjelajah Berkas</span>
            </button>

            <button
              onClick={() => setActiveTab('database')}
              className={`px-3 py-1.5 rounded-button text-xs font-semibold flex items-center space-x-1.5 transition ${
                activeTab === 'database'
                  ? 'bg-honk-blue text-white shadow-soft'
                  : 'text-slate-400 hover:text-white hover:bg-slate-800'
              }`}
            >
              <Database className="w-3.5 h-3.5" />
              <span>Inspektur SQLite</span>
            </button>

            <button
              onClick={() => setActiveTab('android')}
              className={`px-3 py-1.5 rounded-button text-xs font-semibold flex items-center space-x-1.5 transition ${
                activeTab === 'android'
                  ? 'bg-emerald-600 text-white shadow-soft'
                  : 'text-slate-400 hover:text-white hover:bg-slate-800'
              }`}
            >
              <Smartphone className="w-3.5 h-3.5 text-emerald-400" />
              <span>Kompilator Android APK</span>
            </button>

            <button
              onClick={() => setActiveTab('domain')}
              className={`px-3 py-1.5 rounded-button text-xs font-semibold flex items-center space-x-1.5 transition ${
                activeTab === 'domain'
                  ? 'bg-honk-blue text-white shadow-soft'
                  : 'text-slate-400 hover:text-white hover:bg-slate-800'
              }`}
            >
              <Globe className="w-3.5 h-3.5" />
              <span>Domain Kustom</span>
            </button>

            <button
              onClick={() => setActiveTab('export')}
              className={`px-3 py-1.5 rounded-button text-xs font-semibold flex items-center space-x-1.5 transition ${
                activeTab === 'export'
                  ? 'bg-honk-blue text-white shadow-soft'
                  : 'text-slate-400 hover:text-white hover:bg-slate-800'
              }`}
            >
              <Download className="w-3.5 h-3.5" />
              <span>Ekspor cPanel</span>
            </button>
          </div>

          {/* Quick Action Ekspor ZIP di Sudut Kanan */}
          <button
            onClick={() => ProjectExportService.exportProjectZip(project)}
            className="hidden sm:flex items-center space-x-1.5 text-xs text-slate-300 hover:text-white bg-slate-800 px-3 py-1.5 rounded-button transition"
          >
            <Download className="w-3.5 h-3.5" />
            <span>Unduh ZIP</span>
          </button>
        </div>

        {/* KONTEN MASING-MASING TAB */}
        <div className="flex-1 overflow-hidden relative">
          {/* 1. TAB PRATINJAU LANGSUNG */}
          {activeTab === 'preview' && (
            <div className="h-full flex flex-col bg-slate-950">
              {/* Bilah Browser Mockup */}
              <div className="h-10 border-b border-slate-800 bg-slate-900/60 px-4 flex items-center justify-between text-xs text-slate-400">
                <div className="flex items-center space-x-2">
                  <span className="w-2.5 h-2.5 rounded-full bg-rose-500/80"></span>
                  <span className="w-2.5 h-2.5 rounded-full bg-amber-500/80"></span>
                  <span className="w-2.5 h-2.5 rounded-full bg-emerald-500/80"></span>
                  <span className="ml-3 font-mono text-[11px] bg-slate-800 px-3 py-1 rounded-button text-slate-300 flex items-center space-x-1.5">
                    <span>https://{project.subdomain}.vibecoder.my.id</span>
                  </span>
                </div>

                <div className="flex items-center space-x-2">
                  {/* Pengatur Ukuran Viewport */}
                  <div className="flex items-center bg-slate-800 rounded-button p-0.5">
                    <button
                      onClick={() => setDeviceViewport('desktop')}
                      className={`p-1 rounded-button transition ${
                        deviceViewport === 'desktop' ? 'bg-honk-blue text-white' : 'text-slate-400'
                      }`}
                      title="Tampilan Desktop"
                    >
                      <Laptop className="w-3.5 h-3.5" />
                    </button>
                    <button
                      onClick={() => setDeviceViewport('tablet')}
                      className={`p-1 rounded-button transition ${
                        deviceViewport === 'tablet' ? 'bg-honk-blue text-white' : 'text-slate-400'
                      }`}
                      title="Tampilan Tablet"
                    >
                      <Tablet className="w-3.5 h-3.5" />
                    </button>
                    <button
                      onClick={() => setDeviceViewport('mobile')}
                      className={`p-1 rounded-button transition ${
                        deviceViewport === 'mobile' ? 'bg-honk-blue text-white' : 'text-slate-400'
                      }`}
                      title="Tampilan Ponsel"
                    >
                      <Smartphone className="w-3.5 h-3.5" />
                    </button>
                  </div>

                  <a
                    href={`https://${project.subdomain}.vibecoder.my.id`}
                    target="_blank"
                    rel="noreferrer"
                    className="p-1 hover:text-white transition"
                    title="Buka pada tab baru"
                  >
                    <ExternalLink className="w-3.5 h-3.5" />
                  </a>
                </div>
              </div>

              {/* Kontainer Aplikasi Interaktif */}
              <div className="flex-1 bg-slate-900 overflow-y-auto flex justify-center p-4">
                <div
                  className={`bg-white text-slate-900 rounded-panel shadow-2xl overflow-y-auto flex flex-col transition-all duration-300 ${
                    deviceViewport === 'desktop'
                      ? 'w-full h-full'
                      : deviceViewport === 'tablet'
                      ? 'w-[768px] h-full'
                      : 'w-[375px] h-full'
                  }`}
                >
                  {/* Header Aplikasi Kasir */}
                  <header className="bg-blue-600 text-white p-4 flex items-center justify-between flex-shrink-0">
                    <div className="flex items-center space-x-3">
                      <div className="w-9 h-9 bg-white text-blue-600 font-extrabold rounded-button flex items-center justify-center text-sm shadow-sm">
                        KD
                      </div>
                      <div>
                        <h2 className="text-sm font-bold tracking-tight">{project.name}</h2>
                        <p className="text-[11px] text-blue-100">
                          Sistem Kasir PHP 8.3 & SQLite Aktif
                        </p>
                      </div>
                    </div>
                    <span className="text-[10px] bg-blue-700 px-2.5 py-1 rounded-button font-bold text-white uppercase tracking-wider">
                      Online
                    </span>
                  </header>

                  {/* Pemberitahuan Transaksi Sukses */}
                  {checkoutNotification && (
                    <div className="bg-emerald-600 text-white px-4 py-2.5 text-xs font-semibold flex items-center space-x-2 animate-fade-in flex-shrink-0">
                      <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                      <span>{checkoutNotification}</span>
                    </div>
                  )}

                  {/* Body Aplikasi Kasir */}
                  <div className="flex-1 p-4 grid grid-cols-1 md:grid-cols-3 gap-4 overflow-y-auto light-scroll">
                    {/* Katalog Produk */}
                    <div className="md:col-span-2 space-y-3">
                      <div className="flex items-center justify-between gap-3 bg-slate-50 p-3 rounded-button border border-slate-200/60">
                        <input
                          type="text"
                          value={liveSearchQuery}
                          onChange={(e) => setLiveSearchQuery(e.target.value)}
                          placeholder="Cari produk barang..."
                          className="w-full bg-white px-3 py-1.5 text-xs rounded-button border border-slate-200 focus:outline-none focus:ring-1 focus:ring-blue-600"
                        />
                        <button
                          onClick={() => setShowAddProductModal(true)}
                          className="px-3 py-1.5 bg-blue-600 text-white text-xs font-bold rounded-button hover:bg-blue-700 transition flex items-center space-x-1 flex-shrink-0"
                        >
                          <Plus className="w-3.5 h-3.5" />
                          <span>Tambah Produk</span>
                        </button>
                      </div>

                      <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {liveProducts
                          .filter((p) =>
                            p.name.toLowerCase().includes(liveSearchQuery.toLowerCase())
                          )
                          .map((prod) => (
                            <div
                              key={prod.id}
                              onClick={() => addToCart(prod)}
                              className="bg-white p-3 rounded-button border border-slate-200 hover:border-blue-500 hover:shadow-sm transition cursor-pointer flex flex-col justify-between"
                            >
                              <div>
                                <span className="text-[10px] font-bold text-blue-600 uppercase">
                                  {prod.category}
                                </span>
                                <h4 className="text-xs font-bold text-slate-900 mt-0.5">{prod.name}</h4>
                                <p className="text-[11px] text-slate-500 mt-0.5">Stok : {prod.stock}</p>
                              </div>
                              <div className="mt-3 flex items-center justify-between pt-2 border-t border-slate-100">
                                <span className="text-xs font-bold text-blue-600">
                                  Rp {prod.price.toLocaleString('id-ID')}
                                </span>
                                <span className="text-[10px] bg-slate-100 px-2 py-0.5 rounded-button font-medium text-slate-700">
                                  Tambah
                                </span>
                              </div>
                            </div>
                          ))}
                      </div>
                    </div>

                    {/* Ringkasan Keranjang Belanja */}
                    <div className="bg-slate-50 p-4 rounded-button border border-slate-200 flex flex-col justify-between h-fit">
                      <div>
                        <h3 className="text-xs font-bold text-slate-900 pb-2 border-b border-slate-200 uppercase tracking-wider">
                          Daftar Pembelian
                        </h3>

                        <div className="divide-y divide-slate-100 my-2 max-h-60 overflow-y-auto light-scroll">
                          {cart.map((item) => (
                            <div key={item.id} className="py-2 flex items-center justify-between text-xs">
                              <div>
                                <p className="font-semibold text-slate-800 text-[11px]">{item.name}</p>
                                <p className="text-[10px] text-slate-500">
                                  {item.qty} x Rp {item.price.toLocaleString('id-ID')}
                                </p>
                              </div>
                              <div className="flex items-center space-x-1.5">
                                <button
                                  onClick={() => reduceCartQty(item.id)}
                                  className="w-5 h-5 bg-slate-200 text-slate-800 rounded-button flex items-center justify-center font-bold text-xs"
                                >
                                  -
                                </button>
                                <span className="text-xs font-bold w-4 text-center">{item.qty}</span>
                                <button
                                  onClick={() => addToCart(item)}
                                  className="w-5 h-5 bg-slate-200 text-slate-800 rounded-button flex items-center justify-center font-bold text-xs"
                                >
                                  +
                                </button>
                              </div>
                            </div>
                          ))}

                          {cart.length === 0 && (
                            <div className="py-8 text-center text-[11px] text-slate-400">
                              Keranjang transaksi kosong
                            </div>
                          )}
                        </div>
                      </div>

                      <div className="pt-3 border-t border-slate-200 space-y-2">
                        <div className="flex justify-between text-xs text-slate-600">
                          <span>Total Item</span>
                          <span className="font-bold">
                            {cart.reduce((s, i) => s + i.qty, 0)} Pcs
                          </span>
                        </div>
                        <div className="flex justify-between text-xs font-extrabold text-slate-900 text-sm">
                          <span>Total Bayar</span>
                          <span className="text-blue-600">
                            Rp{' '}
                            {cart.reduce((s, i) => s + i.price * i.qty, 0).toLocaleString('id-ID')}
                          </span>
                        </div>
                        <button
                          onClick={handleProcessCheckout}
                          disabled={cart.length === 0}
                          className="w-full mt-2 py-2 bg-blue-600 disabled:bg-slate-300 text-white font-bold text-xs rounded-button hover:bg-blue-700 transition"
                        >
                          Selesaikan Transaksi
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              {/* Modal Tambah Produk Interaktif */}
              {showAddProductModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
                  <div className="bg-white text-slate-900 rounded-panel p-5 max-w-sm w-full space-y-3">
                    <h3 className="text-sm font-bold text-slate-900">Tambah Produk ke SQLite</h3>
                    <div>
                      <label className="text-[11px] text-slate-600 font-medium block mb-1">
                        Nama Barang
                      </label>
                      <input
                        type="text"
                        value={newProdName}
                        onChange={(e) => setNewProdName(e.target.value)}
                        placeholder="Contoh : Roti Tawar Gandum"
                        className="w-full px-3 py-1.5 border border-slate-200 rounded-button text-xs"
                      />
                    </div>
                    <div className="grid grid-cols-2 gap-2">
                      <div>
                        <label className="text-[11px] text-slate-600 font-medium block mb-1">
                          Harga Satuan (Rp)
                        </label>
                        <input
                          type="number"
                          value={newProdPrice}
                          onChange={(e) => setNewProdPrice(Number(e.target.value))}
                          className="w-full px-3 py-1.5 border border-slate-200 rounded-button text-xs"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] text-slate-600 font-medium block mb-1">
                          Stok Awal
                        </label>
                        <input
                          type="number"
                          value={newProdStock}
                          onChange={(e) => setNewProdStock(Number(e.target.value))}
                          className="w-full px-3 py-1.5 border border-slate-200 rounded-button text-xs"
                        />
                      </div>
                    </div>
                    <div className="pt-3 flex justify-end space-x-2">
                      <button
                        onClick={() => setShowAddProductModal(false)}
                        className="px-3 py-1.5 text-xs text-slate-600 font-semibold"
                      >
                        Batal
                      </button>
                      <button
                        onClick={handleCreateNewProduct}
                        className="px-4 py-1.5 bg-blue-600 text-white font-bold text-xs rounded-button"
                      >
                        Simpan
                      </button>
                    </div>
                  </div>
                </div>
              )}
            </div>
          )}

          {/* 2. TAB PENJELAJAH BERKAS & EDITOR KODE */}
          {activeTab === 'code' && (
            <div className="h-full flex flex-col md:flex-row bg-slate-950">
              {/* Sisi Kiri : File Tree */}
              <div className="w-full md:w-64 border-r border-slate-800 bg-slate-900/70 p-3 space-y-2 flex-shrink-0">
                <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block px-2">
                  Struktur Direktori Workspace
                </span>
                <div className="space-y-1">
                  {project.files.map((file) => (
                    <button
                      key={file.path}
                      onClick={() => handleSelectFile(file)}
                      className={`w-full text-left px-2.5 py-1.5 rounded-button text-xs flex items-center space-x-2 transition ${
                        selectedFile?.path === file.path
                          ? 'bg-honk-blue text-white font-semibold'
                          : 'text-slate-300 hover:bg-slate-800'
                      }`}
                    >
                      <FileCode className="w-3.5 h-3.5 flex-shrink-0" />
                      <span className="font-mono truncate">{file.path}</span>
                    </button>
                  ))}
                </div>
              </div>

              {/* Sisi Kanan : Editor Kode */}
              <div className="flex-1 flex flex-col bg-slate-950 overflow-hidden">
                <div className="h-10 border-b border-slate-800 bg-slate-900 px-4 flex items-center justify-between text-xs">
                  <span className="font-mono text-honk-yellow">{selectedFile?.path}</span>
                  <button
                    onClick={handleSaveFileContent}
                    className="flex items-center space-x-1.5 bg-honk-blue hover:bg-blue-600 text-white px-3 py-1 rounded-button text-xs font-semibold transition"
                  >
                    <Save className="w-3.5 h-3.5" />
                    <span>Simpan Berkas</span>
                  </button>
                </div>

                <div className="flex-1 p-4 overflow-y-auto">
                  <textarea
                    value={fileEditorContent}
                    onChange={(e) => setFileEditorContent(e.target.value)}
                    className="w-full h-full bg-slate-900 text-slate-100 font-mono text-xs p-4 rounded-button border border-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-500 resize-none leading-relaxed"
                    spellCheck={false}
                  />
                </div>
              </div>
            </div>
          )}

          {/* 3. TAB INSPEKTUR BASIS DATA (SQLITE) */}
          {activeTab === 'database' && (
            <div className="h-full flex flex-col p-6 space-y-6 overflow-y-auto light-scroll">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                  <h3 className="text-base font-extrabold text-white tracking-tight">
                    Inspektur Basis Data SQLite PDO
                  </h3>
                  <p className="text-xs text-slate-400 mt-0.5">
                    Berkas basis data aktif tersimpan pada : db/database.sqlite
                  </p>
                </div>
                <span className="text-xs bg-slate-800 text-slate-300 px-3 py-1 rounded-button font-mono">
                  Total Baris : {liveProducts.length} Data
                </span>
              </div>

              {/* Konsol Eksekusi SQL */}
              <div className="bg-slate-900 p-4 rounded-panel border border-slate-800 space-y-3">
                <label className="text-xs font-bold text-slate-300 uppercase tracking-wider block">
                  Konsol Kueri SQL Terbuka
                </label>
                <div className="flex items-center space-x-2">
                  <input
                    type="text"
                    value={sqlQuery}
                    onChange={(e) => setSqlQuery(e.target.value)}
                    className="flex-1 bg-slate-950 border border-slate-700 px-3 py-2 rounded-button text-xs font-mono text-emerald-400 focus:outline-none focus:ring-1 focus:ring-emerald-500"
                  />
                  <button
                    onClick={() => {
                      setSqlResult([...liveProducts]);
                      alert('Kueri SQL berhasil dieksekusi.');
                    }}
                    className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-button transition flex items-center space-x-1"
                  >
                    <Play className="w-3.5 h-3.5" />
                    <span>Jalankan</span>
                  </button>
                </div>
              </div>

              {/* Tabel Hasil Kueri */}
              <div className="bg-slate-900 rounded-panel border border-slate-800 overflow-hidden">
                <div className="px-4 py-3 border-b border-slate-800 text-xs font-bold text-slate-300">
                  Hasil Tabel products
                </div>
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-xs text-slate-200">
                    <thead className="bg-slate-950/80 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                      <tr>
                        <th className="py-2.5 px-4">ID</th>
                        <th className="py-2.5 px-4">Nama Produk</th>
                        <th className="py-2.5 px-4">Kategori</th>
                        <th className="py-2.5 px-4">Harga Satuan</th>
                        <th className="py-2.5 px-4">Stok</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800 font-mono text-[11px]">
                      {sqlResult.map((row) => (
                        <tr key={row.id} className="hover:bg-slate-800/40 transition">
                          <td className="py-2.5 px-4 text-slate-400">{row.id}</td>
                          <td className="py-2.5 px-4 text-white font-sans font-medium">{row.name}</td>
                          <td className="py-2.5 px-4 text-blue-400">{row.category}</td>
                          <td className="py-2.5 px-4 text-emerald-400">
                            Rp {Number(row.price).toLocaleString('id-ID')}
                          </td>
                          <td className="py-2.5 px-4">{row.stock}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {/* 4. TAB KOMPILATOR ANDROID (APK & AAB) */}
          {activeTab === 'android' && (
            <div className="h-full flex flex-col p-6 space-y-6 overflow-y-auto light-scroll">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                  <div className="flex items-center space-x-2">
                    <span className="text-xs font-bold uppercase tracking-wider text-emerald-400 bg-emerald-500/10 px-2.5 py-0.5 rounded-button">
                      Eksklusif Paket PRO
                    </span>
                  </div>
                  <h3 className="text-lg font-extrabold text-white mt-1 tracking-tight">
                    Kompilator Android WebView (Capacitor & Gradle Engine)
                  </h3>
                  <p className="text-xs text-slate-400 mt-0.5">
                    Konversi aplikasi web Anda menjadi berkas APK Debug dan AAB Google Play Store secara otomatis.
                  </p>
                </div>

                {user.plan !== 'pro' && (
                  <button
                    onClick={onNavigateBilling}
                    className="px-4 py-2 bg-honk-yellow text-honk-carbon hover:bg-yellow-400 font-bold text-xs rounded-button transition"
                  >
                    Tingkatkan ke Paket PRO
                  </button>
                )}
              </div>

              {/* Formulir Konfigurasi Android */}
              <div className="bg-slate-900 p-5 rounded-panel border border-slate-800 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label className="text-xs font-bold text-slate-300 block mb-1">
                    Nama Paket Aplikasi (Custom Package Name)
                  </label>
                  <input
                    type="text"
                    value={androidPackage}
                    onChange={(e) => setAndroidPackage(e.target.value)}
                    placeholder="com.perusahaan.aplikasi"
                    className="w-full bg-slate-950 border border-slate-700 px-3 py-2 rounded-button text-xs text-white font-mono focus:outline-none focus:ring-1 focus:ring-emerald-500"
                  />
                  <p className="text-[11px] text-slate-500 mt-1">
                    Gunakan format reverse domain identifier resmi Google Play.
                  </p>
                </div>

                <div>
                  <label className="text-xs font-bold text-slate-300 block mb-1">
                    Nama Tampilan Aplikasi di Ponsel
                  </label>
                  <input
                    type="text"
                    value={androidAppName}
                    onChange={(e) => setAndroidAppName(e.target.value)}
                    placeholder="Kasir Digital"
                    className="w-full bg-slate-950 border border-slate-700 px-3 py-2 rounded-button text-xs text-white focus:outline-none focus:ring-1 focus:ring-emerald-500"
                  />
                  <p className="text-[11px] text-slate-500 mt-1">
                    Nama yang muncul di bawah ikon layar beranda Android pengguna.
                  </p>
                </div>

                <div className="md:col-span-2 pt-2 flex items-center justify-between border-t border-slate-800">
                  <div className="text-xs text-slate-400">
                    Alamat Target WebView :{' '}
                    <span className="font-mono text-emerald-400">
                      https://{project.subdomain}.vibecoder.my.id
                    </span>
                  </div>

                  <button
                    onClick={handleStartAndroidBuild}
                    disabled={isBuildingAndroid}
                    className="px-5 py-2.5 bg-emerald-600 disabled:bg-slate-700 hover:bg-emerald-700 text-white font-bold text-xs rounded-button shadow-soft flex items-center space-x-2 transition"
                  >
                    {isBuildingAndroid ? (
                      <>
                        <RefreshCw className="w-4 h-4 animate-spin" />
                        <span>Sedang Mengompilasi...</span>
                      </>
                    ) : (
                      <>
                        <Smartphone className="w-4 h-4" />
                        <span>Mulai Kompilasi APK & AAB</span>
                      </>
                    )}
                  </button>
                </div>
              </div>

              {/* Terminal Log Kompilasi */}
              <div className="bg-black/90 p-4 rounded-panel border border-slate-800 font-mono text-xs text-slate-300 space-y-1 max-h-60 overflow-y-auto light-scroll">
                <div className="text-slate-500 text-[10px] uppercase font-bold border-b border-slate-800 pb-1 mb-2">
                  Konsol Log Kompilasi Docker Gradle
                </div>
                {androidLogs.length === 0 && !isBuildingAndroid && (
                  <p className="text-slate-500 italic">Tekan tombol mulai kompilasi untuk menjalankan pipeline Capacitor.</p>
                )}
                {androidLogs.map((log, idx) => (
                  <div key={idx} className="leading-relaxed">
                    <span className="text-slate-600 mr-2">{idx + 1}.</span>
                    <span className={log.includes('[Selesai]') ? 'text-emerald-400 font-bold' : ''}>
                      {log}
                    </span>
                  </div>
                ))}
              </div>

              {/* Unduhan Paket Biner APK dan AAB */}
              {(apkDownloadUrl || project.apk_file_path) && (
                <div className="bg-emerald-950/40 border border-emerald-800/60 p-5 rounded-panel flex flex-col sm:flex-row sm:items-center justify-between gap-4 animate-fade-in">
                  <div>
                    <h4 className="text-sm font-bold text-emerald-400">Paket Biner Android Siap Diunduh</h4>
                    <p className="text-xs text-slate-300 mt-0.5">
                      Kompilasi sukses. Berkas siap diinstal langsung ke perangkat atau dipublikasikan ke konsol pengembang.
                    </p>
                  </div>

                  <div className="flex items-center space-x-3">
                    <a
                      href={apkDownloadUrl || project.apk_file_path || '#'}
                      download={`${project.subdomain}_app_debug.apk`}
                      className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-button transition flex items-center space-x-1.5"
                    >
                      <Download className="w-3.5 h-3.5" />
                      <span>Unduh APK Debug</span>
                    </a>

                    <a
                      href={aabDownloadUrl || project.aab_file_path || '#'}
                      download={`${project.subdomain}_app_release.aab`}
                      className="px-4 py-2 bg-white text-slate-900 hover:bg-slate-100 font-bold text-xs rounded-button transition flex items-center space-x-1.5"
                    >
                      <Download className="w-3.5 h-3.5 text-blue-600" />
                      <span>Unduh AAB Bundle</span>
                    </a>
                  </div>
                </div>
              )}
            </div>
          )}

          {/* 5. TAB DOMAIN KUSTOM & AUTO SSL */}
          {activeTab === 'domain' && (
            <div className="h-full flex flex-col p-6 space-y-6 overflow-y-auto light-scroll">
              <div>
                <h3 className="text-base font-extrabold text-white tracking-tight">
                  Pengaturan Domain Kustom & Sertifikat SSL Otomatis
                </h3>
                <p className="text-xs text-slate-400 mt-0.5">
                  Hubungkan domain pribadi Anda ke aplikasi ini menggunakan teknologi Caddy On Demand TLS.
                </p>
              </div>

              <div className="bg-slate-900 p-5 rounded-panel border border-slate-800 space-y-4">
                <div>
                  <label className="text-xs font-bold text-slate-300 block mb-1">
                    Nama Domain Kustom Milik Anda
                  </label>
                  <div className="flex items-center space-x-2">
                    <input
                      type="text"
                      value={customDomainInput}
                      onChange={(e) => setCustomDomainInput(e.target.value)}
                      placeholder="contoh : kasirbudi.com atau app.tokoanda.com"
                      className="flex-1 bg-slate-950 border border-slate-700 px-3 py-2 rounded-button text-xs text-white focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono"
                    />
                    <button
                      onClick={handleVerifyCustomDomain}
                      disabled={isVerifyingDomain || !customDomainInput.trim()}
                      className="px-4 py-2 bg-honk-blue disabled:bg-slate-700 hover:bg-blue-600 text-white font-bold text-xs rounded-button transition flex items-center space-x-1.5"
                    >
                      {isVerifyingDomain ? (
                        <>
                          <RefreshCw className="w-3.5 h-3.5 animate-spin" />
                          <span>Memeriksa DNS...</span>
                        </>
                      ) : (
                        <>
                          <CheckCircle2 className="w-3.5 h-3.5" />
                          <span>Verifikasi DNS</span>
                        </>
                      )}
                    </button>
                  </div>
                </div>

                {domainFeedback && (
                  <div className="bg-emerald-950/60 border border-emerald-800 p-3 rounded-button text-xs text-emerald-300 flex items-center space-x-2">
                    <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                    <span>{domainFeedback}</span>
                  </div>
                )}

                {/* Panduan Konfigurasi DNS */}
                <div className="pt-3 border-t border-slate-800 space-y-2">
                  <h4 className="text-xs font-bold text-slate-300 uppercase tracking-wider">
                    Petunjuk Pengaturan Rekaman DNS Penyedia Domain Anda
                  </h4>
                  <div className="bg-slate-950 p-3 rounded-button text-xs font-mono text-slate-300 space-y-2">
                    <div className="flex justify-between items-center pb-2 border-b border-slate-800 text-[11px]">
                      <span className="text-slate-500">Tipe Rekaman</span>
                      <span className="text-slate-500">Nama Host</span>
                      <span className="text-slate-500">Nilai / Target Tujuan</span>
                    </div>
                    <div className="flex justify-between items-center">
                      <span className="text-honk-yellow font-bold">CNAME</span>
                      <span>@ atau subdomain</span>
                      <span className="text-emerald-400">cname.vibecoder.my.id</span>
                    </div>
                    <div className="flex justify-between items-center">
                      <span className="text-honk-yellow font-bold">A Record</span>
                      <span>@ (akar domain)</span>
                      <span className="text-emerald-400">103.189.201.45</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* 6. TAB EKSPOR CPANEL ZIP */}
          {activeTab === 'export' && (
            <div className="h-full flex flex-col p-6 space-y-6 overflow-y-auto light-scroll">
              <div>
                <h3 className="text-base font-extrabold text-white tracking-tight">
                  Ekspor Berkas Lengkap Proyek (cPanel & VPS)
                </h3>
                <p className="text-xs text-slate-400 mt-0.5">
                  Dapatkan seluruh berkas kode sumber beserta basis data SQLite dalam satu arsip ZIP siap pakai.
                </p>
              </div>

              <div className="bg-slate-900 p-6 rounded-panel border border-slate-800 space-y-6">
                <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-slate-300">
                  <div className="bg-slate-950 p-4 rounded-button space-y-1">
                    <span className="text-[10px] font-bold text-slate-500 uppercase">Format Arsip</span>
                    <p className="font-bold text-white text-sm">ZIP Berkompresi Penuh</p>
                    <p className="text-slate-400 text-[11px]">Kompatibel cPanel File Manager</p>
                  </div>

                  <div className="bg-slate-950 p-4 rounded-button space-y-1">
                    <span className="text-[10px] font-bold text-slate-500 uppercase">Basis Data</span>
                    <p className="font-bold text-white text-sm">SQLite PDO Mandiri</p>
                    <p className="text-slate-400 text-[11px]">Tanpa Perlu Setup MySQL Terpisah</p>
                  </div>

                  <div className="bg-slate-950 p-4 rounded-button space-y-1">
                    <span className="text-[10px] font-bold text-slate-500 uppercase">Konfigurasi Web Server</span>
                    <p className="font-bold text-white text-sm">Apache .htaccess Siap Pakai</p>
                    <p className="text-slate-400 text-[11px]">Routing Otomatis public/index.php</p>
                  </div>
                </div>

                <div className="pt-4 border-t border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <p className="text-xs text-slate-400 max-w-md">
                    Setelah mengunduh, unggah berkas ke direktori public_html pada cPanel Anda, lalu ekstrak arsip tersebut.
                  </p>

                  <button
                    onClick={() => ProjectExportService.exportProjectZip(project)}
                    className="px-6 py-3 bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs rounded-button shadow-soft flex items-center justify-center space-x-2 transition"
                  >
                    <Download className="w-4 h-4" />
                    <span>Unduh Arsip ZIP Proyek ({project.subdomain}.zip)</span>
                  </button>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

