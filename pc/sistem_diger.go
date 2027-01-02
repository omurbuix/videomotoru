//go:build !windows

package main

import (
	"context"
	"os/exec"
)

func gizle(*exec.Cmd)                                                {}
func tarayici(string)                                                {}
func acilistaBaslat(bool)                                            {}
func uyanikTut(bool)                                                 {}
func bosYer(string) int64                                            { return 0 }
func simge(ctx context.Context, _ func(), _ func(), _ func() string) { <-ctx.Done() }
