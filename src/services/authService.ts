import { User } from '../types';

export class AuthService {
  private static STORAGE_KEY = 'vibecoder_auth_session';

  private static defaultAdmin: User = {
    id: 1,
    name: 'Administrator Utama',
    email: 'admin@vibecoder.id',
    role: 'admin',
    plan: 'pro',
    pro_expires_at: '2027-12-31 23:59:59',
    ai_credits: 500000,
  };

  private static defaultUser: User = {
    id: 2,
    name: 'Ahmad Fauzi',
    email: 'user@vibecoder.id',
    role: 'user',
    plan: 'pro',
    pro_expires_at: '2026-12-31 23:59:59',
    ai_credits: 85400,
  };

  public static getInitialSession(): User | null {
    try {
      const saved = localStorage.getItem(this.STORAGE_KEY);
      if (saved) {
        return JSON.parse(saved);
      }
    } catch (e) {
      console.error('Gagal membaca sesi pengguna', e);
    }
    return null; // Guest by default, user must login
  }

  public static saveSession(user: User): void {
    localStorage.setItem(this.STORAGE_KEY, JSON.stringify(user));
  }

  public static clearSession(): void {
    localStorage.removeItem(this.STORAGE_KEY);
  }

  public static login(email: string, password?: string): User {
    const cleanEmail = email.toLowerCase().trim();
    if (cleanEmail.includes('admin')) {
      this.saveSession(this.defaultAdmin);
      return this.defaultAdmin;
    }

    const userAccount: User = {
      ...this.defaultUser,
      email: cleanEmail,
      name: cleanEmail.split('@')[0].replace('.', ' ').toUpperCase(),
    };
    this.saveSession(userAccount);
    return userAccount;
  }

  public static register(name: string, email: string): User {
    const newUser: User = {
      id: Date.now(),
      name,
      email: email.toLowerCase().trim(),
      role: 'user',
      plan: 'starter',
      pro_expires_at: null,
      ai_credits: 50000,
    };
    this.saveSession(newUser);
    return newUser;
  }

  public static getDemoAdmin(): User {
    return this.defaultAdmin;
  }

  public static getDemoUser(): User {
    return this.defaultUser;
  }
}

