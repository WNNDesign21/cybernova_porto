//go:build !linux

package kamon

import "net"

// EnableTcpQuickAck is a no-op on non-Linux operating systems
func EnableTcpQuickAck(conn *net.TCPConn) {
	// TCP_QUICKACK is only available on Linux
}
