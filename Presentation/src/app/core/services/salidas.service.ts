import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface FiltrosSalida {
    id_tour?: string | number;
    estado?: string;
    fecha?: string;
}

export interface Salida {
    id_salida: number;
    id_tour: number;
    fecha_hora_inicio: string;
    fecha_hora_fin: string;
    cupo_total: number;
    estado: 'programada' | 'cancelada' | 'finalizada';
    tour?: string;
}

export interface RespuestaSalidas {
    data: Salida[];
    pagination: {
        offset: number;
        limit: number;
        total: number;
    };
}

@Injectable({
    providedIn: 'root'
})
export class SalidasService {

    private readonly apiUrl = `${API_BASE_URL}/salidas-tour`;

    constructor(private http: HttpClient) {}

    obtenerSalidas(
        offset: number,
        limit: number,
        filtros: FiltrosSalida = {}
    ): Observable<RespuestaSalidas> {

        let params = new HttpParams();

        Object.entries(filtros).forEach(([campo, valor]) => {
            if (valor !== undefined && valor !== null && valor !== '') {
                params = params.set(campo, valor.toString());
            }
        });

        return this.http.get<RespuestaSalidas>(
            `${this.apiUrl}/filter/${offset}/${limit}`,
            { params }
        );
    }

    obtenerSalida(id: number): Observable<any> {
        return this.http.get<any>(`${this.apiUrl}/${id}`);
    }

    crearSalida(salida: Partial<Salida>): Observable<any> {
        return this.http.post<any>(this.apiUrl, salida);
    }

    actualizarSalida(id: number, salida: Partial<Salida>): Observable<any> {
        return this.http.put<any>(`${this.apiUrl}/${id}`, salida);
    }

    eliminarSalida(id: number): Observable<any> {
        return this.http.delete<any>(`${this.apiUrl}/${id}`);
    }

    cancelarSalida(id: number): Observable<any> {
        return this.http.patch<any>(
            `${this.apiUrl}/${id}/cancelar`,
            {}
        );
    }
}