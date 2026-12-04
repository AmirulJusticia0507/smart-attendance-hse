import Foundation

struct APIConfig {
    #if DEBUG
    static let baseURL = URL(string: "http://127.0.0.1:8000/api")!
    #else
    static let baseURL = URL(string: "https://YOUR_DOMAIN.example/api")!
    #endif
}

struct LoginResponse: Decodable {
    let tokenType: String
    let token: String
    let user: UserSummary

    enum CodingKeys: String, CodingKey {
        case tokenType = "token_type"
        case token
        case user
    }
}

struct UserSummary: Decodable, Identifiable {
    let id: Int
    let name: String
    let email: String
    let role: String
}

struct AttendanceResponse: Decodable {
    let data: Attendance
}

struct Attendance: Decodable, Identifiable {
    let id: Int
    let employeeId: Int
    let attendanceDate: String
    let checkInAt: String?
    let checkOutAt: String?
    let status: String
    let locationLabel: String?
    let faceConfidence: Double?

    enum CodingKeys: String, CodingKey {
        case id
        case employeeId = "employee_id"
        case attendanceDate = "attendance_date"
        case checkInAt = "check_in_at"
        case checkOutAt = "check_out_at"
        case status
        case locationLabel = "location_label"
        case faceConfidence = "face_confidence"
    }
}

struct APIError: Decodable, Error {
    let message: String
    let errors: [String: [String]]?
}
