import { Injectable, signal, computed } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, tap } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface Usuario {
    id_usuario: number;
    nombre: string;
    apellidos: string;
    correo: string;
    telefono: string | null;
    rol: 'cliente' | 'administrador';
    estado: string;
}

export interface LoginResponse {
    mensaje: string;
    token: string;
    tipo: string;
    expira_en: number;
    usuario: Usuario;
}

export interface RegistroData {
    nombre: string;
    apellidos: string;
    correo: string;
    telefono: string;
    password: string;
}

@Injectable({
    providedIn: 'root'
})
export class AuthService {

    private readonly apiUrl = `${API_BASE_URL}/auth`;

    private tokenActual = signal<string | null>(
        localStorage.getItem('token')
    );

    usuarioActual = signal<Usuario | null>(
        this.obtenerUsuarioGuardado()
    );

    autenticado = computed(() => this.tokenActual() !== null);

    constructor(private http: HttpClient) { }

    login(datos: { correo: string; password: string }): Observable<LoginResponse> {

        return this.http.post<LoginResponse>(
            `${this.apiUrl}/login`,
            datos
        ).pipe(
            tap(respuesta => {
                this.guardarSesion(respuesta);
            })
        );

    }

    register(datos: RegistroData): Observable<any> {

        return this.http.post(
            `${this.apiUrl}/register`,
            datos
        );

    }

    private guardarSesion(respuesta: LoginResponse): void {

        localStorage.setItem('token', respuesta.token);
        localStorage.setItem('usuario', JSON.stringify(respuesta.usuario));

        this.tokenActual.set(respuesta.token);
        this.usuarioActual.set(respuesta.usuario);

    }

    getToken(): string | null {
        return this.tokenActual();
    }

    private obtenerUsuarioGuardado(): Usuario | null {

        const usuario = localStorage.getItem('usuario');

        if (!usuario) {
            return null;
        }

        try {
            return JSON.parse(usuario) as Usuario;
        } catch {
            localStorage.removeItem('usuario');
            return null;
        }

    }

    logout(): void {

        localStorage.removeItem('token');
        localStorage.removeItem('usuario');

        this.tokenActual.set(null);
        this.usuarioActual.set(null);

    }

}