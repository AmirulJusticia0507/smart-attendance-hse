import SwiftUI

struct LoginView: View {
    @EnvironmentObject private var session: AppSession
    @State private var email = ""
    @State private var password = ""

    var body: some View {
        NavigationStack {
            Form {
                Section("VisioGuard") {
                    TextField("Email", text: $email).textInputAutocapitalization(.never).keyboardType(.emailAddress)
                    SecureField("Password", text: $password)
                }
                if let error = session.errorMessage { Text(error).foregroundStyle(.red) }
                Button(session.isLoading ? "Memproses..." : "Masuk") {
                    Task { await session.login(email: email, password: password) }
                }
                .disabled(session.isLoading || email.isEmpty || password.isEmpty)
            }
            .navigationTitle("Login")
        }
    }
}
