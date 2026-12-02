import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface FiltrosReservaTour {
    id_usuario?: string | number;
    id_reserva_hospedaje?: string | number;
    id_salida?: string | number;
    estado?: string;
}

export interface ReservaTourInput {
    id_reserva_hospedaje: number;
    id_salida: number;
    cantidad_personas: number;
}

@Injectable({
    providedIn: 'root'
})
export class ReservasTourService {

    private apiUrl = `${API_BASE_URL}/reservas-tour`;

    constructor(private http: HttpClient) {}

    obtenerReservas(
        offset: number,
        limit: number,
        filtros: FiltrosReservaTour = {}
    ): Observable<any> {

        let params = new HttpParams();

        Object.entries(filtros).forEach(([campo, valor]) => {
            if (valor !== undefined && valor !== null && valor !== '') {
                params = params.set(campo, String(valor));
            }
        });

        return this.http.get<any>(
            `${this.apiUrl}/filter/${offset}/${limit}`,
            { params }
        );
    }

    obtenerReserva(id: number): Observable<any> {
        return this.http.get<any>(`${this.apiUrl}/${id}`);
    }

    crearReserva(reserva: ReservaTourInput): Observable<any> {
        return this.http.post<any>(this.apiUrl, reserva);
    }

    actualizarReserva(
        id: number,
        reserva: Partial<ReservaTourInput>
    ): Observable<any> {
        return this.http.put<any>(`${this.apiUrl}/${id}`, reserva);
    }

    cancelarReserva(id: number): Observable<any> {
        return this.http.patch<any>(
            `${this.apiUrl}/${id}/cancelar`,
            {}
        );
    }

    eliminarReserva(id: number): Observable<any> {
        return this.http.delete<any>(`${this.apiUrl}/${id}`);
    }
}