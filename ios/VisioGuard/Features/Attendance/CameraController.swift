import AVFoundation
import UIKit

@MainActor
final class CameraController: NSObject, ObservableObject, AVCapturePhotoCaptureDelegate {
    let session = AVCaptureSession()
    private let output = AVCapturePhotoOutput()
    private var continuation: CheckedContinuation<Data, Error>?

    func start() async throws {
        guard await AVCaptureDevice.requestAccess(for: .video) else { throw CameraError.denied }
        session.beginConfiguration()
        guard let device = AVCaptureDevice.default(.builtInWideAngleCamera, for: .video, position: .front),
              let input = try? AVCaptureDeviceInput(device: device) else { throw CameraError.unavailable }
        guard session.canAddInput(input), session.canAddOutput(output) else { throw CameraError.unavailable }
        session.addInput(input); session.addOutput(output); session.commitConfiguration()
        session.startRunning()
    }

    func capture() async throws -> Data {
        try await withCheckedThrowingContinuation { continuation in
            self.continuation = continuation
            output.capturePhoto(with: AVCapturePhotoSettings(format: [AVVideoCodecKey: AVVideoCodecType.jpeg]), delegate: self)
        }
    }

    func photoOutput(_ output: AVCapturePhotoOutput, didFinishProcessingPhoto photo: AVCapturePhoto, error: Error?) {
        if let error { continuation?.resume(throwing: error) }
        else if let data = photo.fileDataRepresentation() { continuation?.resume(returning: data) }
        else { continuation?.resume(throwing: CameraError.captureFailed) }
        continuation = nil
    }
}

enum CameraError: LocalizedError {
    case denied, unavailable, captureFailed
    var errorDescription: String? { switch self { case .denied: "Akses kamera ditolak."; case .unavailable: "Kamera tidak tersedia."; case .captureFailed: "Gagal mengambil foto." } }
}
