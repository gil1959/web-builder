import JSZip from 'jszip';
import { Project } from '../types';

export class ProjectExportService {
  static async exportProjectZip(project: Project): Promise<void> {
    const zip = new JSZip();

    // Add standard cPanel .htaccess file
    const htaccessContent = `# Konfigurasi Apache cPanel untuk Aplikasi PHP Native VibeCoder
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ public/index.php [L,QSA]
Options -Indexes
`;

    // Add .env.example
    const envExample = `APP_NAME="${project.name}"
APP_ENV=production
APP_DEBUG=false
APP_URL="https://${project.custom_domain || project.subdomain + '.vibecoder.my.id'}"
DB_CONNECTION=sqlite
DB_DATABASE=db/database.sqlite
`;

    zip.file('.htaccess', htaccessContent);
    zip.file('.env.example', envExample);

    // Add all project files
    for (const file of project.files) {
      zip.file(file.path, file.content);
    }

    // Generate ZIP
    const blob = await zip.generateAsync({ type: 'blob' });
    const downloadUrl = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = downloadUrl;
    link.download = `${project.subdomain}_cpanel_export.zip`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(downloadUrl);
  }
}

