import type { CapacitorConfig } from '@capacitor/cli';

const serverUrl = process.env.CAP_SERVER_URL || 'https://apnaexim.spaceon.in';
const isLocalHttp = serverUrl.startsWith('http://');

const config: CapacitorConfig = {
  appId: 'in.spaceon.apnaexim',
  appName: 'ApnaExim',
  webDir: 'public/mobile-shell',
  server: {
    url: serverUrl,
    cleartext: isLocalHttp,
    errorPath: 'index.html',
  },
  plugins: {
    StatusBar: {
      style: 'DARK',
      backgroundColor: '#011D44',
      overlaysWebView: false,
    },
    SplashScreen: {
      launchShowDuration: 1200,
      launchAutoHide: true,
      backgroundColor: '#011D44',
      androidScaleType: 'CENTER_CROP',
      showSpinner: true,
      androidSpinnerStyle: 'small',
      spinnerColor: '#FF6A00',
    },
  },
  android: {
    backgroundColor: '#011D44',
    allowMixedContent: isLocalHttp,
  },
};

export default config;
