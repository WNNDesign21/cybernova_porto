//go:build linux

package kamon

import (
	"net"
	"syscall"
)

// EnableTcpQuickAck sets TCP_QUICKACK (value 12) on Linux socket to disable delayed ACK
func EnableTcpQuickAck(conn *net.TCPConn) {
	if conn == nil {
		return
	}
	rawConn, err := conn.SyscallConn()
	if err != nil {
		return
	}
	_ = rawConn.Control(func(fd uintptr) {
		const TCP_QUICKACK = 12
		_ = syscall.SetsockoptInt(int(fd), syscall.IPPROTO_TCP, TCP_QUICKACK, 1)
	})
}
