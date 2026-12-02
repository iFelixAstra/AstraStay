import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface FiltrosTour {
    nombre?: string;
    ubicacion?: string;
    id_hospedaje?: string | number;
    estado?: string;
}

export interface Tour {
    id_tour: number;
    id_hospedaje: number;
    hospedaje?: string;
    hospedaje_estado?: 'activo' | 'inactivo';
    nombre: string;
    descripcion: string | null;
    ubicacion: string;
    duracion_minutos: number;
    precio_persona: number;
    edad_minima: number;
    estado: 'activo' | 'inactivo';
}

export interface RespuestaTours {
    data: Tour[];
    pagination: {
        offset: number;
        limit: number;
        total: number;
    };
}

@Injectable({
    providedIn: 'root'
})
export class ToursService {

    private readonly apiUrl = `${API_BASE_URL}/tours`;

    constructor(private http: HttpClient) {}

    obtenerTours(
        offset: number,
        limit: number,
        filtros: FiltrosTour = {}
    ): Observable<RespuestaTours> {

        let params = new HttpParams();

        Object.entries(filtros).forEach(([campo, valor]) => {
            if (valor !== undefined && valor !== null && valor !== '') {
                params = params.set(campo, valor.toString());
            }
        });

        return this.http.get<RespuestaTours>(
            `${this.apiUrl}/filter/${offset}/${limit}`,
            { params }
        );
    }

    obtenerTour(id: number): Observable<{ data: Tour }> {
        return this.http.get<{ data: Tour }>(
            `${this.apiUrl}/${id}`
        );
    }

    crearTour(tour: Partial<Tour>): Observable<any> {
        return this.http.post<any>(this.apiUrl, tour);
    }

    actualizarTour(id: number, tour: Partial<Tour>): Observable<any> {
        return this.http.put<any>(
            `${this.apiUrl}/${id}`,
            tour
        );
    }

    eliminarTour(id: number): Observable<any> {
        return this.http.delete<any>(
            `${this.apiUrl}/${id}`
        );
    }
}