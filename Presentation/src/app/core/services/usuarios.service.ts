import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface Usuario {
    id_usuario: number;
    nombre: string;
    apellidos: string;
    correo: string;
    telefono: string | null;
    rol: 'cliente' | 'administrador';
    estado: 'activo' | 'inactivo';
    created_at: string;
    updated_at?: string;
}

export interface UsuariosResponse {
    data: Usuario[];
    total: number;
    offset: number;
    limit: number;
}

@Injectable({
    providedIn: 'root'
})
export class UsuariosService {

    private apiUrl = `${API_BASE_URL}/usuarios`;

    constructor(private http: HttpClient) {}

    obtenerUsuarios(offset: number, limit: number): Observable<UsuariosResponse> {
        return this.http.get<UsuariosResponse>(
            `${this.apiUrl}/filter/${offset}/${limit}`
        );
    }

    obtenerUsuario(id: number): Observable<any> {
        return this.http.get<any>(`${this.apiUrl}/${id}`);
    }

    crearUsuario(usuario: any): Observable<any> {
        return this.http.post<any>(this.apiUrl, usuario);
    }

    actualizarUsuario(id: number, usuario: any): Observable<any> {
        return this.http.put<any>(`${this.apiUrl}/${id}`, usuario);
    }

    eliminarUsuario(id: number): Observable<any> {
        return this.http.delete<any>(`${this.apiUrl}/${id}`);
    }
}