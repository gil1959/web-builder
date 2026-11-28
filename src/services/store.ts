import { useState, useEffect } from 'react';
import {
  User,
  Plan,
  AiProvider,
  BankAccount,
  Transaction,
  ApiConfig,
  Project,
  ProjectMessage,
  ProjectFile,
  SqliteTable,
} from '../types';
import {
  initialUser,
  initialPlans,
  initialAiProviders,
  initialBankAccounts,
  initialTransactions,
  initialApiConfig,
  initialProjects,
  samplePhpIndex,
  samplePhpApi,
  samplePhpDb,
} from './mockData';

const STORAGE_KEYS = {
  USER: 'vibecoder_user',
  PLANS: 'vibecoder_plans',
  AI_PROVIDERS: 'vibecoder_ai_providers',
  BANK_ACCOUNTS: 'vibecoder_bank_accounts',
  TRANSACTIONS: 'vibecoder_transactions',
  API_CONFIG: 'vibecoder_api_config',
  PROJECTS: 'vibecoder_projects',
  MESSAGES: 'vibecoder_messages',
};

function getStorage<T>(key: string, fallback: T): T {
  try {
    const item = localStorage.getItem(key);
    return item ? JSON.parse(item) : fallback;
  } catch (e) {
    return fallback;
  }
}

function setStorage<T>(key: string, value: T): void {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch (e) {
    console.error('Penyimpanan lokal gagal diperbarui', e);
  }
}

export function useAppStore() {
  const [user, setUserState] = useState<User>(() => getStorage(STORAGE_KEYS.USER, initialUser));
  const [plans] = useState<Plan[]>(() => getStorage(STORAGE_KEYS.PLANS, initialPlans));
  const [aiProviders, setAiProvidersState] = useState<AiProvider[]>(() =>
    getStorage(STORAGE_KEYS.AI_PROVIDERS, initialAiProviders)
  );
  const [bankAccounts] = useState<BankAccount[]>(() =>
    getStorage(STORAGE_KEYS.BANK_ACCOUNTS, initialBankAccounts)
  );
  const [transactions, setTransactionsState] = useState<Transaction[]>(() =>
    getStorage(STORAGE_KEYS.TRANSACTIONS, initialTransactions)
  );
  const [apiConfig, setApiConfigState] = useState<ApiConfig>(() =>
    getStorage(STORAGE_KEYS.API_CONFIG, initialApiConfig)
  );
  const [projects, setProjectsState] = useState<Project[]>(() =>
    getStorage(STORAGE_KEYS.PROJECTS, initialProjects)
  );
  const [messages, setMessagesState] = useState<Record<number, ProjectMessage[]>>(() =>
    getStorage(STORAGE_KEYS.MESSAGES, {
      1: [
        {
          id: 1,
          project_id: 1,
          role: 'user',
          content: 'Buatkan aplikasi kasir retail lengkap dengan kalkulasi total dan pencarian produk otomatis.',
          created_at: '2026-11-10 09:15:30',
        },
        {
          id: 2,
          project_id: 1,
          role: 'assistant',
          content: 'Aplikasi Kasir Budi Digital berhasil dibuat menggunakan arsitektur PHP 8.3 Native, SQLite PDO, Tailwind CSS, dan Alpine.js.',
          provider_used: 'DeepSeek V3',
          tokens_used: 1420,
          credits_deducted: 1420,
          tool_calls: [
            {
              id: 'call_1',
              name: 'write_file',
              arguments: { relative_path: 'includes/db.php' },
              result: 'Berkas basis data SQLite dan tabel produk berhasil diinisialisasi',
              status: 'success',
            },
            {
              id: 'call_2',
              name: 'write_file',
              arguments: { relative_path: 'public/index.php' },
              result: 'Antarmuka kasir interaktif berhasil disimpan',
              status: 'success',
            },
            {
              id: 'call_3',
              name: 'verify_php_syntax',
              arguments: {},
              result: 'Semua berkas PHP lulus verifikasi sintaks tanpa galat',
              status: 'success',
            },
          ],
          created_at: '2026-11-10 09:16:05',
        },
      ],
    })
  );

  // Sync to localStorage
  useEffect(() => {
    setStorage(STORAGE_KEYS.USER, user);
  }, [user]);

  useEffect(() => {
    setStorage(STORAGE_KEYS.AI_PROVIDERS, aiProviders);
  }, [aiProviders]);

  useEffect(() => {
    setStorage(STORAGE_KEYS.TRANSACTIONS, transactions);
  }, [transactions]);

  useEffect(() => {
    setStorage(STORAGE_KEYS.API_CONFIG, apiConfig);
  }, [apiConfig]);

  useEffect(() => {
    setStorage(STORAGE_KEYS.PROJECTS, projects);
  }, [projects]);

  useEffect(() => {
    setStorage(STORAGE_KEYS.MESSAGES, messages);
  }, [messages]);

  // Actions
  const updateUser = (updates: Partial<User>) => {
    setUserState((prev) => ({ ...prev, ...updates }));
  };

  const deductCredits = (amount: number): boolean => {
    if (user.ai_credits < amount) {
      return false;
    }
    setUserState((prev) => ({ ...prev, ai_credits: Math.max(0, prev.ai_credits - amount) }));
    return true;
  };

  const addCredits = (amount: number) => {
    setUserState((prev) => ({ ...prev, ai_credits: prev.ai_credits + amount }));
  };

  const updateApiConfig = (newConfig: Partial<ApiConfig>) => {
    setApiConfigState((prev) => {
      const updated = { ...prev, ...newConfig };
      // Also update matching AI provider API keys
      setAiProvidersState((providers) =>
        providers.map((p) => {
          if (p.name === 'deepseek' && newConfig.deepseek_api_key !== undefined) {
            return { ...p, api_key: newConfig.deepseek_api_key, base_url: newConfig.deepseek_base_url || p.base_url };
          }
          if (p.name === 'gemini' && newConfig.gemini_api_key !== undefined) {
            return { ...p, api_key: newConfig.gemini_api_key, base_url: newConfig.gemini_base_url || p.base_url };
          }
          if (p.name === 'openai' && newConfig.openai_api_key !== undefined) {
            return { ...p, api_key: newConfig.openai_api_key, base_url: newConfig.openai_base_url || p.base_url };
          }
          return p;
        })
      );
      return updated;
    });
  };

  const updateAiProvider = (id: number, updates: Partial<AiProvider>) => {
    setAiProvidersState((prev) =>
      prev.map((provider) => (provider.id === id ? { ...provider, ...updates } : provider))
    );
  };

  const createProject = (name: string, customSubdomain?: string, appType?: string): Project => {
    const cleanSub = (customSubdomain || name.toLowerCase().replace(/[^a-z0-9]/g, '')).slice(0, 20);
    const newId = projects.length > 0 ? Math.max(...projects.map((p) => p.id)) + 1 : 1;

    const newProject: Project = {
      id: newId,
      user_id: user.id,
      name,
      subdomain: cleanSub || `aplikasi${newId}`,
      custom_domain: null,
      custom_domain_verified: false,
      storage_path: `/var/www/workspaces/${cleanSub || `aplikasi${newId}`}`,
      status: 'active',
      android_package_name: `com.vibecoder.${cleanSub || `app${newId}`}`,
      android_app_name: name,
      apk_file_path: null,
      aab_file_path: null,
      build_status: 'idle',
      build_logs: [],
      created_at: new Date().toISOString().replace('T', ' ').slice(0, 19),
      updated_at: new Date().toISOString().replace('T', ' ').slice(0, 19),
      app_type: appType || 'Aplikasi Web Kustom',
      files: [
        {
          path: 'public/index.php',
          name: 'index.php',
          content: samplePhpIndex,
          language: 'php',
        },
        {
          path: 'public/api.php',
          name: 'api.php',
          content: samplePhpApi,
          language: 'php',
        },
        {
          path: 'includes/db.php',
          name: 'db.php',
          content: samplePhpDb,
          language: 'php',
        },
        {
          path: 'db/database.sqlite',
          name: 'database.sqlite',
          content: '[SQLite Binary File Structure: Initialized]',
          language: 'sql',
        },
        {
          path: 'README.md',
          name: 'README.md',
          content: `# ${name}\n\nAplikasi dibangun dengan VibeCoder PaaS.\nArsitektur: PHP 8.3 Native, SQLite PDO, Tailwind CSS, Alpine.js.`,
          language: 'markdown',
        },
      ],
      database: [
        {
          name: 'products',
          columns: ['id', 'name', 'category', 'price', 'stock', 'created_at'],
          records: [
            { id: 1, name: 'Produk Contoh Pertama', category: 'Umum', price: 25000, stock: 100, created_at: '2026-11-11 12:00:00' },
          ],
        },
      ],
    };

    setProjectsState((prev) => [newProject, ...prev]);
    return newProject;
  };

  const updateProject = (id: number, updates: Partial<Project>) => {
    setProjectsState((prev) =>
      prev.map((project) =>
        project.id === id
          ? { ...project, ...updates, updated_at: new Date().toISOString().replace('T', ' ').slice(0, 19) }
          : project
      )
    );
  };

  const deleteProject = (id: number) => {
    setProjectsState((prev) => prev.filter((project) => project.id !== id));
  };

  const addProjectMessage = (
    projectId: number,
    message: Omit<ProjectMessage, 'id' | 'project_id' | 'created_at'>
  ) => {
    const newMsg: ProjectMessage = {
      ...message,
      id: Date.now(),
      project_id: projectId,
      created_at: new Date().toISOString().replace('T', ' ').slice(0, 19),
    };

    setMessagesState((prev) => ({
      ...prev,
      [projectId]: [...(prev[projectId] || []), newMsg],
    }));

    if (message.credits_deducted) {
      deductCredits(message.credits_deducted);
    }
  };

  const createTransaction = (
    planId: number,
    paymentType: 'tripay' | 'manual_transfer',
    paymentChannel: string,
    bankAccountId?: number
  ): Transaction => {
    const selectedPlan = plans.find((p) => p.id === planId) || plans[1];
    const uniqueCode = paymentType === 'manual_transfer' ? Math.floor(100 + Math.random() * 899) : 0;
    const feeAmount = paymentType === 'tripay' ? 1500 : 0;
    const totalAmount = selectedPlan.price + uniqueCode + feeAmount;
    const dateStr = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    const randNum = Math.floor(1000 + Math.random() * 9000);
    const invoiceNumber = `INV${dateStr}${randNum}`;

    const newTx: Transaction = {
      id: transactions.length + 1,
      invoice_number: invoiceNumber,
      user_id: user.id,
      plan_id: planId,
      payment_type: paymentType,
      payment_channel: paymentChannel,
      tripay_reference: paymentType === 'tripay' ? `TP${Date.now()}` : null,
      bank_account_id: bankAccountId || null,
      base_amount: selectedPlan.price,
      unique_code: uniqueCode,
      fee_amount: feeAmount,
      total_amount: totalAmount,
      payment_proof_path: null,
      status: paymentType === 'tripay' ? 'unpaid' : 'waiting_verification',
      admin_notes: null,
      paid_at: null,
      expired_at: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString().replace('T', ' ').slice(0, 19),
      created_at: new Date().toISOString().replace('T', ' ').slice(0, 19),
    };

    setTransactionsState((prev) => [newTx, ...prev]);
    return newTx;
  };

  const approveTransaction = (transactionId: number, notes?: string) => {
    setTransactionsState((prev) =>
      prev.map((tx) => {
        if (tx.id === transactionId) {
          const matchingPlan = plans.find((p) => p.id === tx.plan_id);
          // Upgrade user to Pro and add bonus credits
          setUserState((u) => ({
            ...u,
            plan: 'pro',
            pro_expires_at: '2027-11-11 23:59:59',
            ai_credits: u.ai_credits + (matchingPlan?.ai_credits_bonus || 250000),
          }));

          return {
            ...tx,
            status: 'paid',
            admin_notes: notes || 'Pembayaran telah disetujui administrator',
            paid_at: new Date().toISOString().replace('T', ' ').slice(0, 19),
          };
        }
        return tx;
      })
    );
  };

  const rejectTransaction = (transactionId: number, reason?: string) => {
    setTransactionsState((prev) =>
      prev.map((tx) =>
        tx.id === transactionId
          ? {
              ...tx,
              status: 'rejected',
              admin_notes: reason || 'Bukti transfer tidak sesuai atau dana belum masuk',
            }
          : tx
      )
    );
  };

  return {
    user,
    updateUser,
    deductCredits,
    addCredits,
    plans,
    aiProviders,
    updateAiProvider,
    bankAccounts,
    transactions,
    createTransaction,
    approveTransaction,
    rejectTransaction,
    apiConfig,
    updateApiConfig,
    projects,
    createProject,
    updateProject,
    deleteProject,
    messages,
    addProjectMessage,
  };
}

