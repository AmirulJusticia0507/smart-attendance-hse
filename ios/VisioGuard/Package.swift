// swift-tools-version: 5.9
import PackageDescription

let package = Package(
    name: "VisioGuard",
    platforms: [.iOS(.v17)],
    products: [.library(name: "VisioGuard", targets: ["VisioGuard"])],
    targets: [.target(name: "VisioGuard")]
)
