import Foundation
import SwiftUI

@MainActor
final class AppSession: ObservableObject {
    @Published var user: UserSummary?
    @Published var isLoading = false
    @Published var errorMessage: String?

    private let api = APIClient.shared

    func restore() async {
        guard await api.restoreSession() != nil else { return }
        // Sanctum token tidak membawa profil; aplikasi meminta login ulang jika
        // token sudah tidak valid saat request berikutnya.
    }

    func login(email: String, password: String) async {
        isLoading = true
        errorMessage = nil
        defer { isLoading = false }
        do { user = try await api.login(email: email, password: password).user }
        catch { errorMessage = error.localizedDescription }
    }

    func logout() async {
        await api.logout()
        user = nil
    }
}

struct RootView: View {
    @EnvironmentObject private var session: AppSession

    var body: some View {
        Group {
            if session.user == nil { LoginView() } else { AttendanceView() }
        }
        .task { await session.restore() }
    }
}
