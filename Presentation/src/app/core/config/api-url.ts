import { Capacitor } from '@capacitor/core';

export const API_BASE_URL = Capacitor.isNativePlatform()
    ? 'http://localhost:9090/api'
    : 'http://localhost:9090/api';