import Foundation

struct AttendancePayload {
    let action: String
    let selfie: Data
    let latitude: Double
    let longitude: Double
}

final class APIClient {
    static let shared = APIClient()
    private let keychain = KeychainStore()

    func login(email: String, password: String) async throws -> LoginResponse {
        var request = URLRequest(url: APIConfig.baseURL.appendingPathComponent("login"))
        request.httpMethod = "POST"
        request.setValue("application/json", forHTTPHeaderField: "Content-Type")
        request.httpBody = try JSONSerialization.data(withJSONObject: ["email": email, "password": password])
        let response: LoginResponse = try await send(request)
        try await keychain.save(token: response.token)
        return response
    }

    func logout() async {
        if let token = await keychain.token() {
            var request = URLRequest(url: APIConfig.baseURL.appendingPathComponent("logout"))
            request.httpMethod = "POST"
            request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
            _ = try? await URLSession.shared.data(for: request)
        }
        await keychain.delete()
    }

    func restoreSession() async -> String? { await keychain.token() }

    func submitAttendance(_ payload: AttendancePayload) async throws -> Attendance {
        guard let token = await keychain.token() else { throw APIClientError.unauthorized }
        var request = URLRequest(url: APIConfig.baseURL.appendingPathComponent("attendance"))
        request.httpMethod = "POST"
        let boundary = "Boundary-\(UUID().uuidString)"
        request.setValue("multipart/form-data; boundary=\(boundary)", forHTTPHeaderField: "Content-Type")
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        request.httpBody = multipartBody(payload, boundary: boundary)
        let response: AttendanceResponse = try await send(request)
        return response.data
    }

    private func multipartBody(_ payload: AttendancePayload, boundary: String) -> Data {
        var body = Data()
        func field(_ name: String, _ value: String) {
            body.append(Data("--\(boundary)\r\nContent-Disposition: form-data; name=\"\(name)\"\r\n\r\n\(value)\r\n".utf8))
        }
        field("action", payload.action)
        field("latitude", String(payload.latitude))
        field("longitude", String(payload.longitude))
        body.append(Data("--\(boundary)\r\nContent-Disposition: form-data; name=\"selfie\"; filename=\"selfie.jpg\"\r\nContent-Type: image/jpeg\r\n\r\n".utf8))
        body.append(payload.selfie)
        body.append(Data("\r\n--\(boundary)--\r\n".utf8))
        return body
    }

    private func send<T: Decodable>(_ request: URLRequest) async throws -> T {
        let (data, response) = try await URLSession.shared.data(for: request)
        guard let http = response as? HTTPURLResponse else { throw APIClientError.invalidResponse }
        guard (200..<300).contains(http.statusCode) else {
            if let error = try? JSONDecoder().decode(APIError.self, from: data) { throw error }
            throw APIClientError.http(http.statusCode)
        }
        return try JSONDecoder().decode(T.self, from: data)
    }
}

enum APIClientError: LocalizedError {
    case unauthorized
    case invalidResponse
    case http(Int)
    var errorDescription: String? {
        switch self { case .unauthorized: "Sesi login tidak tersedia."; case .invalidResponse: "Respons server tidak valid."; case .http(let code): "Server mengembalikan HTTP \(code)." }
    }
}
