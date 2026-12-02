import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface FiltrosHospedaje {
    nombre?: string;
    tipo?: string;
    provincia?: string;
    canton?: string;
    estado?: string;
}

@Injectable({
    providedIn: 'root'
})
export class HospedajesService {

    private apiUrl = `${API_BASE_URL}/hospedajes`;

    constructor(private http: HttpClient) {}

    obtenerHospedajes(
        offset: number,
        limit: number,
        filtros: FiltrosHospedaje = {}
    ): Observable<any> {

        let params = new HttpParams();

        Object.entries(filtros).forEach(([campo, valor]) => {
            if (valor !== undefined && valor !== null && valor.trim() !== '') {
                params = params.set(campo, valor.trim());
            }
        });

        return this.http.get<any>(
            `${this.apiUrl}/filter/${offset}/${limit}`,
            { params }
        );
    }

    obtenerHospedaje(id: number): Observable<any> {
        return this.http.get<any>(`${this.apiUrl}/${id}`);
    }

    crearHospedaje(hospedaje: any): Observable<any> {
        return this.http.post<any>(this.apiUrl, hospedaje);
    }

    actualizarHospedaje(id: number, hospedaje: any): Observable<any> {
        return this.http.put<any>(`${this.apiUrl}/${id}`, hospedaje);
    }

    eliminarHospedaje(id: number): Observable<any> {
        return this.http.delete<any>(`${this.apiUrl}/${id}`);
    }
}