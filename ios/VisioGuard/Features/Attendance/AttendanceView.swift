import SwiftUI

struct AttendanceView: View {
    @EnvironmentObject private var session: AppSession
    @StateObject private var camera = CameraController()
    @StateObject private var location = LocationController()
    @State private var action = "check_in"
    @State private var isSubmitting = false
    @State private var message: String?

    var body: some View {
        NavigationStack {
            VStack(spacing: 20) {
                CameraPreview(camera: camera)
                    .frame(height: 360)
                    .clipShape(RoundedRectangle(cornerRadius: 16))
                Picker("Aksi", selection: $action) {
                    Text("Check-in").tag("check_in")
                    Text("Check-out").tag("check_out")
                }
                .pickerStyle(.segmented)
                if let message { Text(message).foregroundStyle(.secondary) }
                Button {
                    Task { await submit() }
                } label: {
                    Label(isSubmitting ? "Mengirim..." : action == "check_in" ? "Ambil Foto & Check-in" : "Ambil Foto & Check-out", systemImage: "faceid")
                        .frame(maxWidth: .infinity)
                }
                .buttonStyle(.borderedProminent)
                .disabled(isSubmitting)
                Button("Keluar") { Task { await session.logout() } }
                    .buttonStyle(.borderless)
            }
            .padding()
            .navigationTitle("Absensi")
            .task { try? await camera.start() }
        }
    }

    private func submit() async {
        isSubmitting = true
        defer { isSubmitting = false }
        do {
            async let photo = camera.capture()
            async let coordinate = location.currentCoordinate()
            let attendance = try await APIClient.shared.submitAttendance(AttendancePayload(
                action: action,
                selfie: try await photo,
                latitude: try await coordinate.latitude,
                longitude: try await coordinate.longitude,
            ))
            message = attendance.checkOutAt == nil ? "Check-in berhasil." : "Check-out berhasil."
        } catch {
            message = error.localizedDescription
        }
    }
}
