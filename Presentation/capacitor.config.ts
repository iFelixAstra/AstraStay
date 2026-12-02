import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
    appId: 'com.felix.reservasturismo',
    appName: 'Reservas de Hospedaje y Tours',
    webDir: 'dist/reservas-turismo/browser',
    server: {
        androidScheme: 'http',
        cleartext: true,
    },
    plugins: {
        CapacitorHttp: {
            enabled: true
        }
    }
};

export default config;