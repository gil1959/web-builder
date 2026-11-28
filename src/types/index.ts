export type UserPlan = 'starter' | 'pro';
export type UserRole = 'user' | 'admin';

export interface User {
  id: number;
  name: string;
  email: string;
  role: UserRole;
  plan: UserPlan;
  pro_expires_at: string | null;
  ai_credits: number;
}

export interface Plan {
  id: number;
  slug: string;
  name: string;
  type: 'subscription' | 'one_time' | 'credit_topup';
  price: number;
  ai_credits_bonus: number;
  duration_days: number | null;
  allow_custom_domain: boolean;
  allow_source_export: boolean;
  allow_android_build: boolean;
  is_active: boolean;
  features: string[];
}

export interface AiProvider {
  id: number;
  name: string;
  label: string;
  model_id: string;
  base_url: string;
  api_key: string;
  priority: number;
  status: 'active' | 'exhausted' | 'rate_limited' | 'down';
  cooldown_until: string | null;
  total_tokens_used: number;
  last_error: string | null;
}

export interface ProjectFile {
  path: string;
  name: string;
  content: string;
  language: string;
}

export interface SqliteRecord {
  id: number;
  [key: string]: any;
}

export interface SqliteTable {
  name: string;
  columns: string[];
  records: SqliteRecord[];
}

export interface Project {
  id: number;
  user_id: number;
  name: string;
  subdomain: string;
  custom_domain: string | null;
  custom_domain_verified: boolean;
  storage_path: string;
  status: 'building' | 'active' | 'suspended';
  android_package_name: string;
  android_app_name: string;
  apk_file_path: string | null;
  aab_file_path: string | null;
  build_status: 'idle' | 'building' | 'success' | 'failed';
  build_logs: string[];
  created_at: string;
  updated_at: string;
  files: ProjectFile[];
  database: SqliteTable[];
  app_type: string;
}

export interface ToolCall {
  id: string;
  name: string;
  arguments: Record<string, any>;
  result?: string;
  status: 'pending' | 'success' | 'failed';
}

export interface ProjectMessage {
  id: number;
  project_id: number;
  role: 'user' | 'assistant' | 'tool';
  content: string;
  tool_calls?: ToolCall[];
  provider_used?: string;
  tokens_used?: number;
  credits_deducted?: number;
  created_at: string;
}

export interface BankAccount {
  id: number;
  bank_name: string;
  account_number: string;
  account_holder: string;
  is_active: boolean;
}

export interface Transaction {
  id: number;
  invoice_number: string;
  user_id: number;
  plan_id: number;
  payment_type: 'tripay' | 'manual_transfer';
  payment_channel: string;
  tripay_reference: string | null;
  bank_account_id: number | null;
  base_amount: number;
  unique_code: number;
  fee_amount: number;
  total_amount: number;
  payment_proof_path: string | null;
  status: 'unpaid' | 'waiting_verification' | 'paid' | 'expired' | 'rejected';
  admin_notes: string | null;
  paid_at: string | null;
  expired_at: string;
  created_at: string;
}

export interface ApiConfig {
  deepseek_api_key: string;
  deepseek_base_url: string;
  deepseek_model: string;
  gemini_api_key: string;
  gemini_base_url: string;
  gemini_model: string;
  openai_api_key: string;
  openai_base_url: string;
  openai_model: string;
  tripay_merchant_code: string;
  tripay_api_key: string;
  tripay_private_key: string;
  tripay_mode: 'sandbox' | 'production';
  base_domain: string;
  caddy_verify_url: string;
}

